<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Services\PermissionService;
use App\Services\SystemSetupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemSetupController extends Controller
{
    public function __construct(
        private readonly SystemSetupService $setup,
        private readonly PermissionService $permissions,
    ) {}

    public function status(Request $request): JsonResponse
    {
        $this->enforceAdmin($request);

        return response()->json($this->setup->status());
    }

    public function migrate(Request $request): JsonResponse
    {
        $this->enforceAdmin($request);
        $request->validate(['confirm' => ['required', 'boolean', 'accepted']]);

        $result = $this->setup->runMigrations();

        ActivityLogger::record('SYSTEM_SETUP_MIGRATE', 'APPLICATION_SETTINGS', $request->user()->id, 'system_setup', null, 'Ran migrations from settings page', null, $result);

        return response()->json(['message' => 'Migrations completed.', 'result' => $result]);
    }

    public function seedBase(Request $request): JsonResponse
    {
        $this->enforceAdmin($request);
        $data = $request->validate([
            'confirm' => ['required', 'boolean', 'accepted'],
            'modules' => ['required', 'array', 'min:1'],
            'modules.*' => ['string'],
        ]);

        $result = $this->setup->runBase($data['modules']);

        ActivityLogger::record('SYSTEM_SETUP_SEED_BASE', 'APPLICATION_SETTINGS', $request->user()->id, 'system_setup', null, 'Ran base seeders from settings page', null, $result);

        return response()->json(['message' => 'Base setup completed.', 'result' => $result]);
    }

    public function seedDemo(Request $request): JsonResponse
    {
        $this->enforceAdmin($request);
        $data = $request->validate([
            'confirm' => ['required', 'boolean', 'accepted'],
            'modules' => ['required', 'array', 'min:1'],
            'modules.*' => ['string'],
            'tables' => ['sometimes', 'array'],
        ]);

        $tables = $data['tables'] ?? [];
        $normalizedTables = [];
        if (is_array($tables)) {
            foreach ($tables as $moduleKey => $moduleTables) {
                if (! is_string($moduleKey) || ! is_array($moduleTables)) {
                    continue;
                }
                $normalizedTables[$moduleKey] = array_values(array_filter($moduleTables, fn ($v) => is_string($v)));
            }
        }

        $result = $this->setup->runDemo($data['modules'], $normalizedTables);

        ActivityLogger::record('SYSTEM_SETUP_SEED_DEMO', 'APPLICATION_SETTINGS', $request->user()->id, 'system_setup', null, 'Ran demo seeders from settings page', ['modules' => $data['modules'], 'tables' => $normalizedTables], $result);

        return response()->json(['message' => 'Demo data seeding completed.', 'result' => $result]);
    }

    private function enforceAdmin(Request $request): void
    {
        abort_if(
            ! $this->permissions->isAdmin($request->user()),
            403,
            'System setup is restricted to administrators.'
        );
    }
}
