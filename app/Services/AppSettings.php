<?php

namespace App\Services;

use App\Models\ApplicationSetting;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Single entry point for the administrator-editable application settings.
 *
 * Owns the settings that live in the application_settings singleton row:
 *   - empInitialCode   -> builds emp_master.empCode on insert.
 *   - backupFolderPath -> where the backup service writes its archives.
 *   - wrapTableText    -> global wrap/truncate preference for native tables.
 *   - empNameDetail   -> single detail shown under an employee name in the list.
 *
 * Defaults are defined here (not in the controllers) so there is exactly one
 * place that decides how an employee code is built.
 */
class AppSettings
{
    /** Width of the zero-padded numeric part of an employee code. */
    public const EMP_CODE_PAD = 7;

    public const DEFAULT_EMP_INITIAL_CODE = 'CIMH';

    /** Longest prefix the settings screen accepts; leaves room for the padded id. */
    public const MAX_EMP_INITIAL_CODE = 10;

    /** Mirrors application_settings.backupFolderPath varchar width. */
    public const BACKUP_FOLDER_MAX = 255;

    /** Default for the global "wrap long cell text" table preference. */
    public const DEFAULT_WRAP_TABLE_TEXT = false;

    /** Single detail allowed underneath an employee name. */
    public const EMP_NAME_DETAIL_OPTIONS = ['code', 'email', 'mobile', 'none'];

    public const DEFAULT_EMP_NAME_DETAIL = 'code';

    /**
     * The singleton settings row, created with defaults on first use so callers
     * never have to branch on "has an admin ever saved settings yet".
     */
    public function current(): ApplicationSetting
    {
        $setting = ApplicationSetting::query()->orderBy('settingID')->first();

        if ($setting !== null) {
            return $setting;
        }

        // refresh() so DB-level defaults (notably version) are present on the
        // returned model, exactly like the master controllers do after create().
        return ApplicationSetting::query()->create([
            'empInitialCode' => self::DEFAULT_EMP_INITIAL_CODE,
            'backupFolderPath' => null,
            'wrapTableText' => self::DEFAULT_WRAP_TABLE_TEXT,
            'empNameDetail' => self::DEFAULT_EMP_NAME_DETAIL,
            'status' => ApplicationSetting::STATUS_ACTIVE,
        ])->refresh();
    }

    public function empInitialCode(): string
    {
        $code = trim((string) $this->current()->empInitialCode);

        return $code !== '' ? $code : self::DEFAULT_EMP_INITIAL_CODE;
    }

    /**
     * Global preference for the native CIMH tables: when true, overflowing cell
     * values wrap onto multiple lines instead of being cut off with an ellipsis.
     */
    public function wrapTableText(): bool
    {
        return (bool) $this->current()->wrapTableText;
    }

    /**
     * Single detail allowed underneath the employee name in the Employee Master
     * list. Empty or unexpected values degrade to the documented default.
     */
    public function employeeNameDetail(): string
    {
        $value = $this->current()->empNameDetail;

        return in_array($value, self::EMP_NAME_DETAIL_OPTIONS, true)
            ? $value
            : self::DEFAULT_EMP_NAME_DETAIL;
    }

    /**
     * Employee code for a given empID: the configured prefix followed by the id
     * zero-padded to EMP_CODE_PAD, e.g. "CIMH" + 3 => "CIMH0000003".
     */
    public function employeeCode(int $empID): string
    {
        return $this->empInitialCode().str_pad((string) $empID, self::EMP_CODE_PAD, '0', STR_PAD_LEFT);
    }

    /**
     * Placeholder for the INSERT that must run before the auto-increment empID
     * exists. Random so concurrent inserts can never collide; always replaced by
     * employeeCode() within the same transaction.
     */
    public function temporaryEmployeeCode(): string
    {
        return 'TMP'.strtoupper(Str::random(9));
    }

    /**
     * Configured backup folder, or null when the private Laravel disk should be
     * used. Unusable stored values degrade to null instead of being trusted.
     */
    public function backupFolder(): ?string
    {
        $path = trim((string) $this->current()->backupFolderPath);

        return $path === '' ? null : $this->safeBackupFolder($path);
    }

    /**
     * Why a candidate folder path cannot be used, or null when it is acceptable.
     * An empty value is acceptable and means "leave the setting unset".
     *
     * This is the only allow-list for backup destinations, so both the settings
     * screen and the backup service go through it.
     */
    public function backupFolderProblem(mixed $value): ?string
    {
        $path = is_string($value) ? trim($value) : '';

        if ($path === '') {
            return null;
        }

        // A null byte can truncate the path inside a syscall.
        if (str_contains($path, "\0")) {
            return 'The backup folder path contains an invalid character.';
        }

        // Stream wrappers (php://, phar://, data://, ...) would turn a stored
        // setting into a read/write gadget, so only plain filesystem paths pass.
        if (preg_match('#^[a-zA-Z][a-zA-Z0-9+.\-]*://#', $path) === 1) {
            return 'The backup folder must be a plain filesystem path.';
        }

        // No parent traversal: a stored setting must not be able to climb out of
        // whatever directory it names.
        foreach (preg_split('#[\\\\/]+#', $path) as $segment) {
            if ($segment === '..') {
                return 'The backup folder path cannot contain "..".';
            }
        }

        $isAbsolute = str_starts_with($path, '/')
            || preg_match('#^[A-Za-z]:[\\\\/]#', $path) === 1;

        if (! $isAbsolute) {
            return 'The backup folder must be an absolute path.';
        }

        $normalized = $this->trimSlashes($path);

        if ($normalized === '') {
            return 'The backup folder path is invalid.';
        }

        if (mb_strlen($normalized) > self::BACKUP_FOLDER_MAX) {
            return 'The backup folder path is too long.';
        }

        if (file_exists($normalized)) {
            if (! is_dir($normalized)) {
                return 'That path is a file, not a folder.';
            }

            if (! is_writable($normalized)) {
                return 'That folder is not writable.';
            }
        }

        return null;
    }

    /**
     * The acceptable normalised path, or null when the value must be rejected.
     */
    public function safeBackupFolder(mixed $value): ?string
    {
        $path = is_string($value) ? trim($value) : '';

        if ($path === '' || $this->backupFolderProblem($path) !== null) {
            return null;
        }

        return $this->trimSlashes($path);
    }

    /**
     * Validation rules for the settings screen so an unusable path comes back as
     * a normal 422 on backupFolderPath rather than a 500 from the backup service.
     *
     * @return array<string, array<int, mixed>>
     */
    public function backupFolderRules(): array
    {
        return [
            'backupFolderPath' => [
                'nullable',
                'string',
                'max:'.self::BACKUP_FOLDER_MAX,
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $problem = $this->backupFolderProblem($value);

                    if ($problem !== null) {
                        $fail($problem);
                    }
                },
            ],
        ];
    }

    /**
     * Normalised value to persist, or null to clear the setting.
     *
     * @throws ValidationException
     */
    public function validatedBackupFolder(mixed $value): ?string
    {
        $normalized = $this->safeBackupFolder($value);

        if ($normalized === null && trim((string) $value) !== '') {
            Validator::make(
                ['backupFolderPath' => $value],
                $this->backupFolderRules()
            )->validate();
        }

        return $normalized;
    }

    private function trimSlashes(string $path): string
    {
        return rtrim($path, '\\/');
    }
}
