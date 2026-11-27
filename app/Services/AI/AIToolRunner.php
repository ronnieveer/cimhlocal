<?php

namespace App\Services\AI;

use App\Models\Center;
use App\Models\CountryMaster;
use App\Models\EmpMaster;
use App\Models\Form;
use App\Models\FormButton;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use App\Services\AIAuditLogger;
use App\Services\PermissionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The ONLY way the assistant's offline engine reads application data.
 *
 * Each tool:
 *   1. resolves the module from the natural-language keyword,
 *   2. verifies the authenticated user's read permission on that module,
 *   3. queries only safe columns through Eloquent,
 *   4. audits the access, and returns a plain, minimised payload.
 *
 * The assistant can never reach the database any other way.
 */
class AIToolRunner
{
    /**
     * Optional module keys:
     *   displayColumn - column used as the row title (defaults to nameColumn).
     *   searchColumns - columns a keyword search matches (defaults to nameColumn).
     *   activeOnly    - hide inactive rows (status 0) as well as deleted ones.
     *
     * @var array<string, array{subject: string, model: class-string<Model>, label: string, singular: string, plural: string, nameColumn: string, createdColumn: string, columns: array<string, string>, select: array<int, string>, keywords: array<int, string>, displayColumn?: string, searchColumns?: array<int, string>, activeOnly?: bool}>
     */
    private const MODULES = [
        'country' => [
            'subject' => 'masters-country',
            'model' => CountryMaster::class,
            'label' => 'Countries',
            'singular' => 'country',
            'plural' => 'countries',
            'nameColumn' => 'countryName',
            'createdColumn' => 'createdDateTime',
            'columns' => ['countryID' => 'ID', 'countryName' => 'Country Name', 'status' => 'Status'],
            'select' => ['countryID', 'countryName', 'status'],
            'keywords' => ['country', 'countries', 'nation'],
        ],
        'user' => [
            'subject' => 'acl-users',
            'model' => User::class,
            'label' => 'Users',
            'singular' => 'user',
            'plural' => 'users',
            'nameColumn' => 'name',
            'createdColumn' => 'created_at',
            'activeOnly' => true,
            'columns' => ['id' => 'ID', 'name' => 'Name', 'user_name' => 'User Name', 'email' => 'Email', 'status' => 'Status'],
            'select' => ['id', 'name', 'user_name', 'email', 'status'],
            // "employee"/"staff" deliberately do NOT live here: those words belong
            // to the employee module below, not to the application login users.
            'keywords' => ['user', 'users'],
        ],
        'employee' => [
            'subject' => 'salary-emp-details',
            'model' => EmpMaster::class,
            'label' => 'Employees',
            'singular' => 'employee',
            'plural' => 'employees',
            'nameColumn' => 'empFirstName',
            'createdColumn' => 'createdDateTime',
            'activeOnly' => true,
            // Only non-sensitive identity columns - never salary, bank, PF,
            // Aadhaar/PAN or contact numbers.
            'columns' => ['empID' => 'ID', 'empCode' => 'Employee Code', 'empFirstName' => 'First Name', 'empLastName' => 'Last Name', 'status' => 'Status'],
            'select' => ['empID', 'empCode', 'empFirstName', 'empLastName', 'status'],
            'displayColumn' => 'empCode',
            'searchColumns' => ['empFirstName', 'empLastName', 'empCode'],
            'keywords' => ['employee', 'employees', 'emp', 'staff'],
        ],
        'role' => [
            'subject' => 'acl-roles',
            'model' => Role::class,
            'label' => 'Roles',
            'singular' => 'role',
            'plural' => 'roles',
            'nameColumn' => 'userRoleName',
            'createdColumn' => 'createdDateTime',
            'columns' => ['userRoleID' => 'ID', 'userRoleName' => 'Role Name', 'status' => 'Status'],
            'select' => ['userRoleID', 'userRoleName', 'status'],
            'keywords' => ['role', 'roles', 'permission group'],
        ],
        'menu' => [
            'subject' => 'acl-menus',
            'model' => Menu::class,
            'label' => 'Menus',
            'singular' => 'menu',
            'plural' => 'menus',
            'nameColumn' => 'menuName',
            'createdColumn' => 'createdDateTime',
            'columns' => ['menuID' => 'ID', 'menuName' => 'Menu Name', 'hrefAction' => 'Route', 'status' => 'Status'],
            'select' => ['menuID', 'menuName', 'hrefAction', 'status'],
            'keywords' => ['menu', 'menus', 'navigation'],
        ],
        'form' => [
            'subject' => 'acl-forms',
            'model' => Form::class,
            'label' => 'Forms',
            'singular' => 'form',
            'plural' => 'forms',
            'nameColumn' => 'formName',
            'createdColumn' => 'createdDateTime',
            'columns' => ['formID' => 'ID', 'formName' => 'Form Name', 'status' => 'Status'],
            'select' => ['formID', 'formName', 'status'],
            'keywords' => ['form', 'forms'],
        ],
        'button' => [
            'subject' => 'acl-buttons',
            'model' => FormButton::class,
            'label' => 'Buttons',
            'singular' => 'button',
            'plural' => 'buttons',
            'nameColumn' => 'formButtonName',
            'createdColumn' => 'createdDateTime',
            'columns' => ['formButtonID' => 'ID', 'formButtonName' => 'Button Name', 'status' => 'Status'],
            'select' => ['formButtonID', 'formButtonName', 'status'],
            'keywords' => ['button', 'buttons', 'action button'],
        ],
        'center' => [
            'subject' => 'acl-users',
            'model' => Center::class,
            'label' => 'Centers',
            'singular' => 'center',
            'plural' => 'centers',
            'nameColumn' => 'centerName',
            'createdColumn' => 'createdDateTime',
            'columns' => ['centerID' => 'ID', 'centerName' => 'Center Name', 'maxCapacity' => 'Max Capacity', 'status' => 'Status'],
            'select' => ['centerID', 'centerName', 'maxCapacity', 'status'],
            'keywords' => ['center', 'centers', 'branch', 'location'],
        ],
    ];

    public function __construct(private readonly PermissionService $permissions) {}

    public function modules(): array
    {
        return array_keys(self::MODULES);
    }

    public function module(string $keyword): ?array
    {
        $key = strtolower(trim($keyword));

        if ($key === '') {
            return null;
        }

        // First pass: the keyword appears as a whole word. This keeps closely
        // related modules apart - "employee" must not fall through to "user".
        foreach (self::MODULES as $module => $def) {
            foreach ($def['keywords'] as $w) {
                if ($this->containsWord($key, $w)) {
                    return ['key' => $module] + $def;
                }
            }
        }

        // Second pass: loose substring match, kept for the phrasings the word
        // match cannot catch (e.g. "the roles-and-permissions page").
        foreach (self::MODULES as $module => $def) {
            foreach ($def['keywords'] as $w) {
                if (str_contains($key, $w)) {
                    return ['key' => $module] + $def;
                }
            }
        }

        return null;
    }

    private function containsWord(string $text, string $word): bool
    {
        return (bool) preg_match('/(?<![\p{L}\p{N}])'.preg_quote($word, '/').'(?![\p{L}\p{N}])/ui', $text);
    }

    public function canRead(User $user, string $subject): bool
    {
        return $this->permissions->can($user, 'read', $subject);
    }

    /**
     * Summarize a module for the current user.
     *
     * @return array{subject: string, label: string, permitted: bool, rows: array<int, array<string, mixed>>, columns: array<string, string>}|array{subject: string, label: string, permitted: false}
     */
    public function summarize(User $user, array $module, int $limit = 5, string $keyword = ''): array
    {
        $subject = $module['subject'];

        if (! $this->canRead($user, $subject)) {
            return [
                'subject' => $subject,
                'label' => $module['label'],
                'permitted' => false,
            ];
        }

        $rows = $this->rows($module, $user, $limit);

        AIAuditLogger::record($user, permission: $subject, tool: 'read:'.($module['key'] ?? 'data'), summary: 'read '.$module['label']);

        return [
            'subject' => $subject,
            'label' => $module['label'],
            'permitted' => true,
            'rows' => $rows,
            'columns' => $module['columns'],
        ];
    }

    /**
     * Search a module by its name column (LIKE, parameterized). Enforces the
     * same read authorization as every other tool and audits the access.
     *
     * @return array{subject: string, label: string, permitted: bool, keyword: string, rows: array<int, array<string, mixed>>, columns: array<string, string>}|array{subject: string, label: string, permitted: false, keyword: string}
     */
    public function search(User $user, array $module, string $keyword, int $limit = 10): array
    {
        $subject = $module['subject'];

        if (! $this->canRead($user, $subject)) {
            return [
                'subject' => $subject,
                'label' => $module['label'],
                'permitted' => false,
                'keyword' => $keyword,
            ];
        }

        $needle = trim($keyword);
        $searchColumns = $module['searchColumns'] ?? [$module['nameColumn']];

        /** @var Model $model */
        $model = $module['model'];

        $query = $model::query()->select($module['select']);

        $query->where(function (Builder $q) use ($searchColumns, $needle) {
            foreach ($searchColumns as $column) {
                $q->orWhere($column, 'like', '%'.$needle.'%');
            }
        });

        if (in_array('status', $module['select'], true)) {
            $query->where('status', '!=', 2)
                ->when((bool) ($module['activeOnly'] ?? false), fn (Builder $q) => $q->where('status', '!=', 0));
        }

        $rows = $query->orderBy($module['nameColumn'])->limit($limit)->get()
            ->map(fn (Model $row): array => $this->presentRow($row, $module))
            ->values()
            ->all();

        AIAuditLogger::record($user, permission: $subject, tool: 'search:'.($module['key'] ?? 'data'), summary: 'search '.$module['label'].' for "'.$needle.'"');

        return [
            'subject' => $subject,
            'label' => $module['label'],
            'permitted' => true,
            'keyword' => $needle,
            'rows' => $rows,
            'columns' => $module['columns'],
        ];
    }

    /**
     * Fetch a single record by its primary key. Enforces read authorization and
     * audits the access. Never trusts the AI-provided id without validating it.
     *
     * @return array{subject: string, label: string, permitted: bool, found: bool, row: array<string, mixed>|null, columns: array<string, string>|null}|array{subject: string, label: string, permitted: false, found: false}
     */
    public function get(User $user, array $module, int $id): array
    {
        $subject = $module['subject'];

        if (! $this->canRead($user, $subject)) {
            return [
                'subject' => $subject,
                'label' => $module['label'],
                'permitted' => false,
                'found' => false,
            ];
        }

        /** @var Model $model */
        $model = $module['model'];
        $row = $model::query()
            ->select($module['select'])
            ->find((int) $id);

        if ($row === null) {
            AIAuditLogger::record($user, permission: $subject, tool: 'get:'.($module['key'] ?? 'data'), summary: 'get '.$module['label'].' #'.$id.' (not found)');

            return [
                'subject' => $subject,
                'label' => $module['label'],
                'permitted' => true,
                'found' => false,
                'row' => null,
                'columns' => null,
            ];
        }

        AIAuditLogger::record($user, permission: $subject, tool: 'get:'.($module['key'] ?? 'data'), summary: 'get '.$module['label'].' #'.$id);

        return [
            'subject' => $subject,
            'label' => $module['label'],
            'permitted' => true,
            'found' => true,
            'row' => $this->presentRow($row, $module),
            'columns' => $module['columns'],
        ];
    }

    /**
     * Controlled-tool catalog: one search_* and one get_* tool per module, each
     * with a name, description, JSON-schema inputs and the permission subject it
     * requires. This is the only list an AI is allowed to reference; the tools
     * themselves always re-check authorization on invocation.
     *
     * @return array<int, array{name: string, description: string, subject: string, parameters: array<string, mixed>}>
     */
    public function tools(): array
    {
        $catalog = [];

        foreach (self::MODULES as $key => $def) {
            $searchColumns = $def['searchColumns'] ?? [$def['nameColumn']];
            $searchLabels = implode(' / ', array_map(
                fn (string $column): string => $def['columns'][$column] ?? $column,
                $searchColumns,
            ));

            $catalog[] = [
                'name' => 'search_'.$key,
                'description' => "Search {$def['label']} by {$searchLabels} using a partial match.",
                'subject' => $def['subject'],
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'keyword' => ['type' => 'string', 'description' => "Text to match against {$searchLabels}."],
                        'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 20, 'default' => 10],
                    ],
                    'required' => ['keyword'],
                ],
            ];

            $catalog[] = [
                'name' => 'get_'.$key,
                'description' => "Get one {$def['singular']} by its id.",
                'subject' => $def['subject'],
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Primary key of the record.'],
                    ],
                    'required' => ['id'],
                ],
            ];
        }

        return $catalog;
    }

    /** @return array<int, array<string, mixed>> */
    private function rows(array $module, User $user, int $limit): array
    {
        /** @var Model $model */
        $model = $module['model'];

        $query = $model::query();

        if (in_array('status', $module['select'], true) && method_exists($model, 'getTable')) {
            $query->where('status', '!=', 2)
                ->when((bool) ($module['activeOnly'] ?? false), fn (Builder $q) => $q->where('status', '!=', 0));
        }

        return $query
            ->select($module['select'])
            ->orderByDesc($module['createdColumn'])
            ->limit($limit)
            ->get()
            ->map(fn (Model $row): array => $this->presentRow($row, $module))
            ->values()
            ->all();
    }

    /** @param  array<string, string>  $module Module definition (from self::MODULES). */
    private function presentRow(Model $row, array $module): array
    {
        $out = [];

        foreach (array_keys($module['columns']) as $col) {
            $value = $row->getAttribute($col);
            $out[$col] = $col === 'status' ? $this->statusLabel($value) : (is_scalar($value) ? $value : (string) $value);
        }

        return $out;
    }

    /**
     * Project knowledge index built from the live menu/forms structure plus
     * static guidance. Never sends raw DB to the model - only friendly labels.
     */
    public function projectKnowledge(): array
    {
        return [
            'modules' => $this->moduleIndex(),
            'guidance' => [
                'Countries' => 'Masters â†’ Country Master. Use Add Country to create, the table toolbar to search/filter, and Export (Excel/PDF) for bulk work.',
                'Users' => 'Access Control â†’ Users. Add a user, assign a role and select their center access under Access Control.',
                'Employees' => 'Salary â†’ Employee Details. Add an employee, then use the Personal, Work, Contact, Bank, PF, Contract, Education, Documents and Family tabs for the details.',
                'Roles' => 'Access Control â†’ Roles. Manage roles and use the role permission matrix to grant form/button access per role.',
                'Menus' => 'Access Control â†’ Menus. Structure the sidebar: groups are top-level menus, leaves link to forms.',
                'Forms' => 'Access Control â†’ Forms. Each form is a permission subject; visit the role matrix to allow actions per role.',
                'Backup' => 'You can ask the assistant to generate a backup. It is created by a fixed, safe service on the server.',
            ],
        ];
    }

    private function moduleIndex(): array
    {
        return collect(self::MODULES)->map(fn (array $def, string $key) => [
            'key' => $key,
            'label' => $def['label'],
            'subject' => $def['subject'],
        ])->values()->all();
    }

    private function statusLabel(mixed $value): string
    {
        return (int) $value === 1 ? 'Active' : ((int) $value === 2 ? 'Deleted' : 'Inactive');
    }
}
