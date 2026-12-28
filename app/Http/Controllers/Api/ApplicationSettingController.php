<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Services\AppSettings;
use App\Services\OptimisticRecordUpdater;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Administrator-only application settings.
 *
 * The routes already carry can:read|update,application-settings so the sidebar
 * entry, the router guard and the API agree, and only the Admin role is granted
 * that subject. enforceAdmin() is kept as well because these settings control
 * server behaviour (the generated employee code prefix and where backups are
 * written), so access must stay admin-only even if the grant is ever widened.
 */
class ApplicationSettingController extends Controller
{
    public function __construct(
        private readonly AppSettings $settings,
        private readonly PermissionService $permissions,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $this->enforceAdmin($request);

        return response()->json(['settings' => $this->settings->current()]);
    }

    public function update(Request $request): JsonResponse
    {
        $this->enforceAdmin($request);

        $data = $request->validate([
            'empInitialCode' => [
                'required',
                'string',
                'max:'.AppSettings::MAX_EMP_INITIAL_CODE,
                'regex:/^[A-Za-z0-9]+$/',
            ],
            ...$this->settings->backupFolderRules(),
            'wrapTableText' => ['sometimes', 'boolean'],
            'empNameDetail' => ['sometimes', 'string', 'in:'.implode(',', AppSettings::EMP_NAME_DETAIL_OPTIONS)],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $current = $this->settings->current();

        $values = [
            'empInitialCode' => strtoupper($data['empInitialCode']),
            'backupFolderPath' => $this->settings->validatedBackupFolder($data['backupFolderPath'] ?? null),
        ];
        $fields = ['empInitialCode', 'backupFolderPath'];

        // Optional so existing clients that do not know about the UI preference
        // keep working without having to send it on every save.
        if (array_key_exists('wrapTableText', $data)) {
            $values['wrapTableText'] = (bool) $data['wrapTableText'];
            $fields[] = 'wrapTableText';
        }

        if (array_key_exists('empNameDetail', $data)) {
            $values['empNameDetail'] = $data['empNameDetail'];
            $fields[] = 'empNameDetail';
        }

        $result = app(OptimisticRecordUpdater::class)->update(
            $current,
            $values,
            $fields,
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'These settings were modified by another user while you were editing them. Your changes were not saved.',
                'settings' => $this->settings->current(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'settings' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'APPLICATION_SETTINGS',
            $request->user()->id,
            'applicationSetting',
            $result['record']->settingID,
            'Application settings updated',
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['settings' => $result['record']]);
    }

    private function enforceAdmin(Request $request): void
    {
        abort_if(
            ! $this->permissions->isAdmin($request->user()),
            403,
            'Application settings are restricted to administrators.'
        );
    }
}
