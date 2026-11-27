<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApplicationRule;
use App\Services\ActivityLogger;
use App\Services\CimhTableList;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Administrator-authored, display-only rules ("Rules" button -> modal).
 *
 * Two very different audiences share this controller:
 *
 *   - The admin screens (index/store/update/destroy) maintain the rule text.
 *     The routes carry can:read|create|update|delete,application-rules and only
 *     the Admin role holds that subject, plus enforceAdmin() re-checks
 *     PermissionService::isAdmin() on top - same belt-and-braces pair
 *     ApplicationSettingController uses.
 *
 *   - forPage() is what the in-app Rules button calls. Every authenticated user
 *     may read the rules for a page they can already open, so the check is
 *     performed here against the requested pageKey (which is the CASL subject)
 *     rather than by a fixed route middleware - the subject varies per call.
 *     Nothing here grants access: a user who cannot open the page is refused the
 *     same page's rules.
 */
class ApplicationRuleController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissions,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->enforceAdmin($request);

        $payload = CimhTableList::make(
            ApplicationRule::query()
                ->with('button:formButtonID,formButtonName')
                ->with('createdBy:id,user_name')
                ->with('modifiedBy:id,user_name')
                ->where('status', '!=', ApplicationRule::STATUS_DELETED),
            [
                'primaryKey' => 'ruleID',
                'select' => ['ruleID', 'ruleTitle', 'pageKey', 'tabKey', 'formButtonID', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'],
                'searchable' => ['ruleTitle', 'pageKey', 'tabKey'],
                'sortColumns' => [
                    'ruleID' => 'ruleID',
                    'ruleTitle' => 'ruleTitle',
                    'pageKey' => 'pageKey',
                    'tabKey' => 'tabKey',
                    'status' => 'status',
                    'modifiedDateTime' => 'modifiedDateTime',
                ],
                'defaultSort' => ['ruleTitle', 'asc'],
                'filters' => [
                    // Only 0/1 are honoured; anything else (the list sends an empty
                    // string for "All", which normalizeParams keeps out of the
                    // query entirely) leaves the result set untouched.
                    'status' => fn ($q, $value) => in_array((string) $value, ['0', '1'], true)
                        ? $q->where('status', (int) $value)
                        : $q,
                    'pageKey' => fn ($q, $value) => $q->where('pageKey', (string) $value),
                ],
            ],
        )->respond($request);

        return response()->json($payload);
    }

    /**
     * Rules for the page/tab the caller asked about.
     *
     * pageKey is client supplied, so it is used as the CASL subject of an
     * explicit server-side check rather than trusted: the caller must already
     * hold read on it. Validation keeps it to the shape of a real subject so a
     * crafted value cannot turn this into a lookup probe.
     */
    public function forPage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pageKey' => ['required', 'string', 'max:'.ApplicationRule::PAGE_KEY_MAX, 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'tabKey' => ['nullable', 'string', 'max:'.ApplicationRule::TAB_KEY_MAX, 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
        ]);

        abort_unless(
            $this->permissions->can($request->user(), 'read', $data['pageKey']),
            403,
            'You do not have permission to view the rules for this page.',
        );

        $rules = ApplicationRule::query()
            ->select(['ruleID', 'ruleTitle', 'ruleContent'])
            ->forPage($data['pageKey'], $data['tabKey'] ?? null)
            ->get()
            ->map(fn (ApplicationRule $rule) => [
                'ruleID' => $rule->ruleID,
                'ruleTitle' => $rule->ruleTitle,
                'ruleContent' => $rule->ruleContent,
            ]);

        return response()->json(['rules' => $rules]);
    }

    public function show(Request $request, ApplicationRule $rule): JsonResponse
    {
        $this->enforceAdmin($request);

        abort_if($rule->status === ApplicationRule::STATUS_DELETED, 404);

        return response()->json(['rule' => $rule->fresh('button:formButtonID,formButtonName')]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->enforceAdmin($request);

        $data = $this->validated($request);

        $rule = ApplicationRule::create($data + [
            'status' => $data['status'] ?? ApplicationRule::STATUS_ACTIVE,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
        ]);

        ActivityLogger::record(
            'CREATE',
            'APPLICATION_RULE',
            $request->user()->id,
            'applicationRule',
            $rule->ruleID,
            'Application rule created: '.$rule->ruleTitle,
        );

        return response()->json([
            'rule' => $rule->fresh('button:formButtonID,formButtonName'),
        ], 201);
    }

    public function update(Request $request, ApplicationRule $rule): JsonResponse
    {
        $this->enforceAdmin($request);

        $data = $this->validated($request, $rule);

        $rule->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record(
            'UPDATE',
            'APPLICATION_RULE',
            $request->user()->id,
            'applicationRule',
            $rule->ruleID,
            'Application rule updated: '.$rule->ruleTitle,
        );

        return response()->json([
            'rule' => $rule->fresh('button:formButtonID,formButtonName'),
        ]);
    }

    public function destroy(Request $request, ApplicationRule $rule): JsonResponse
    {
        $this->enforceAdmin($request);

        ActivityLogger::record(
            'DELETE',
            'APPLICATION_RULE',
            $request->user()->id,
            'applicationRule',
            $rule->ruleID,
            'Application rule soft-deleted: '.$rule->ruleTitle,
        );

        // Soft delete: flag only - no row is ever removed from the database.
        $rule->update([
            'status' => ApplicationRule::STATUS_DELETED,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Rule deleted.']);
    }

    public function toggleStatus(Request $request, ApplicationRule $rule): JsonResponse
    {
        $this->enforceAdmin($request);

        $rule->update([
            'status' => (int) $request->input('status', 0) === 1
                ? ApplicationRule::STATUS_ACTIVE
                : ApplicationRule::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['rule' => $rule->fresh()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?ApplicationRule $rule = null): array
    {
        $data = $request->validate([
            'ruleTitle' => ['required', 'string', 'max:'.ApplicationRule::TITLE_MAX],
            'pageKey' => ['required', 'string', 'max:'.ApplicationRule::PAGE_KEY_MAX, 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'tabKey' => ['nullable', 'string', 'max:'.ApplicationRule::TAB_KEY_MAX, 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'ruleContent' => ['required', 'string', 'max:'.ApplicationRule::CONTENT_MAX],
            'formButtonID' => ['nullable', 'integer', 'exists:form_button_master,formButtonID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        // Empty strings from an unfilled select/text box mean "not set", not a
        // literal empty key - storing '' would make the rule unmatchable by the
        // modal, which looks for NULL.
        $data['tabKey'] = ($data['tabKey'] ?? null) === '' ? null : ($data['tabKey'] ?? null);
        $data['formButtonID'] = ($data['formButtonID'] ?? null) === '' ? null : ($data['formButtonID'] ?? null);

        // Same reasoning for status: an omitted key must not become NULL, because
        // `+` below keeps whatever is already in $data.
        $data['status'] = ($data['status'] ?? null) === null
            ? ApplicationRule::STATUS_ACTIVE
            : (int) $data['status'];

        // A soft-deleted rule must not be reachable through the admin screens.
        if ($rule !== null && $rule->status === ApplicationRule::STATUS_DELETED) {
            abort(404);
        }

        return $data;
    }

    private function enforceAdmin(Request $request): void
    {
        abort_if(
            ! $this->permissions->isAdmin($request->user()),
            403,
            'Application rules are restricted to administrators.',
        );
    }
}
