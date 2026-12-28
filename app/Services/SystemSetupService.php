<?php

namespace App\Services;

use Database\Seeders\AclSeeder;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\AiAssistantSeeder;
use Database\Seeders\AiDemoDataSeeder;
use Database\Seeders\ApplicationRulesSeeder;
use Database\Seeders\ApplicationSettingsSeeder;
use Database\Seeders\CenterSeeder;
use Database\Seeders\ChaitanyaLegacyAccessSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\FinanceDemoDataSeeder;
use Database\Seeders\FormButtonSeeder;
use Database\Seeders\InventoryDemoDataSeeder;
use Database\Seeders\MasterDemoDataSeeder;
use Database\Seeders\MessengerDemoDataSeeder;
use Database\Seeders\MessengerSeeder;
use Database\Seeders\PatientDemoDataSeeder;
use Database\Seeders\ReportLayoutSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SalaryDemoDataSeeder;
use Database\Seeders\SystemDemoDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemSetupService
{
    /** @return array<string,mixed> */
    public function registry(): array
    {
        return [
            'base_modules' => $this->baseModules(),
            'demo_modules' => $this->demoModules(),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public function baseModules(): array
    {
        return [
            ['key' => 'core_acl', 'label' => 'Core ACL / Roles / Menus', 'seeders' => [FormButtonSeeder::class, RoleSeeder::class, CenterSeeder::class, AclSeeder::class], 'depends_on' => []],
            ['key' => 'admin_users', 'label' => 'Admin / Demo Users (login)', 'seeders' => [AdminUserSeeder::class, DemoUserSeeder::class], 'depends_on' => ['core_acl']],
            ['key' => 'app_settings', 'label' => 'Application Settings & Rules', 'seeders' => [ApplicationSettingsSeeder::class, ApplicationRulesSeeder::class], 'depends_on' => ['core_acl']],
            ['key' => 'ai_setup', 'label' => 'AI Assistant Setup', 'seeders' => [AiAssistantSeeder::class], 'depends_on' => ['core_acl']],
            ['key' => 'messenger_setup', 'label' => 'Messenger Setup', 'seeders' => [MessengerSeeder::class], 'depends_on' => ['core_acl']],
            ['key' => 'reports_setup', 'label' => 'Report Layout Setup', 'seeders' => [ReportLayoutSeeder::class], 'depends_on' => ['core_acl']],
            ['key' => 'legacy_access', 'label' => 'Legacy Access Import (optional)', 'seeders' => [ChaitanyaLegacyAccessSeeder::class], 'depends_on' => ['core_acl']],
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public function demoModules(): array
    {
        return [
            [
                'key' => 'masters',
                'label' => 'Masters / Reference Data',
                'seeder' => MasterDemoDataSeeder::class,
                'depends_on' => [],
                'tables' => $this->masterTables(),
            ],
            [
                'key' => 'employees_salary',
                'label' => 'Employees & Salary',
                'seeder' => SalaryDemoDataSeeder::class,
                'depends_on' => ['masters'],
                'tables' => [
                    $this->table('emp_master', 'Employee Master', []),
                    $this->table('emp_contact_details', 'Employee Contact Details', ['masters.emp_master']),
                    $this->table('emp_bank_details', 'Employee Bank Details', ['masters.emp_master']),
                    $this->table('emp_work_details', 'Employee Work Details', ['masters.emp_master']),
                    $this->table('emp_pf_details', 'Employee PF Details', ['masters.emp_master']),
                    $this->table('emp_contract_details', 'Employee Contract Details', ['masters.emp_master']),
                    $this->table('emp_education_details', 'Employee Education Details', ['masters.emp_master']),
                    $this->table('emp_doc_details', 'Employee Document Details', ['masters.emp_master']),
                    $this->table('emp_family_details', 'Employee Family Details', ['masters.emp_master']),
                    $this->table('emp_salary_master', 'Employee Salary Master', ['masters.emp_master']),
                    $this->table('emp_extra_work_details', 'Employee Extra Work', ['masters.emp_master']),
                    $this->table('emp_attendance_master', 'Employee Attendance', ['masters.emp_master']),
                    $this->table('emp_attendance_details', 'Employee Attendance Details', ['masters.emp_master']),
                    $this->table('emp_other_deduction', 'Employee Other Deductions', ['masters.emp_master']),
                    $this->table('emp_salary_remarks', 'Employee Salary Remarks', ['masters.emp_master']),
                    $this->table('leave_application_details', 'Leave Applications', ['masters.emp_master']),
                    $this->table('leave_details', 'Leave Details', ['masters.emp_master']),
                    $this->table('emp_seperation_master', 'Employee Separation', ['masters.emp_master']),
                    $this->table('monthly_salary_transaction_master', 'Monthly Salary Transactions', ['masters.emp_master']),
                ],
            ],
            [
                'key' => 'patients',
                'label' => 'Patients / Admission / Receipts',
                'seeder' => PatientDemoDataSeeder::class,
                'depends_on' => ['masters'],
                'tables' => [
                    $this->table('patient_master', 'Patient Master', []),
                    $this->table('patient_family_details', 'Patient Family Details', ['patients.patient_master']),
                    $this->table('patient_psychiatric_details', 'Patient Psychiatric Details', ['patients.patient_master']),
                    $this->table('patient_nominee_details', 'Patient Nominee Details', ['patients.patient_master']),
                    $this->table('patient_admission', 'Patient Admission', ['patients.patient_master']),
                    $this->table('patient_admission_movement', 'Patient Admission Movement', ['patients.patient_admission']),
                    $this->table('patient_receipt_header', 'Patient Receipt Header', ['patients.patient_master']),
                    $this->table('patient_receipt_detail', 'Patient Receipt Detail', ['patients.patient_receipt_header']),
                    $this->table('patient_voucher_master', 'Patient Voucher Master', ['patients.patient_master']),
                    $this->table('patient_voucher_detail', 'Patient Voucher Detail', ['patients.patient_voucher_master']),
                    $this->table('patient_leaves', 'Patient Leaves', ['patients.patient_master']),
                    $this->table('patient_discharge_summary', 'Patient Discharge Summary', ['patients.patient_admission']),
                ],
            ],
            [
                'key' => 'inventory',
                'label' => 'Inventory',
                'seeder' => InventoryDemoDataSeeder::class,
                'depends_on' => ['masters'],
                'tables' => [
                    $this->table('inv_purchase_header', 'Purchase Header', []),
                    $this->table('inv_purchase_detail', 'Purchase Detail', ['inventory.inv_purchase_header']),
                    $this->table('inv_requestfromcenter_header', 'Request From Center Header', []),
                    $this->table('inv_requestfromcenter_detail', 'Request From Center Detail', ['inventory.inv_requestfromcenter_header']),
                    $this->table('inv_issuetocenter_header', 'Issue To Center Header', ['inventory.inv_requestfromcenter_header']),
                    $this->table('inv_issuetocenter_detail', 'Issue To Center Detail', ['inventory.inv_issuetocenter_header']),
                    $this->table('inv_issue_header', 'Issue Header', []),
                    $this->table('inv_issue_detail', 'Issue Detail', ['inventory.inv_issue_header']),
                    $this->table('inv_return_header', 'Return Header', []),
                    $this->table('inv_return_detail', 'Return Detail', ['inventory.inv_return_header']),
                    $this->table('inv_transaction_master', 'Inventory Transaction', ['inventory.inv_purchase_header']),
                ],
            ],
            [
                'key' => 'finance',
                'label' => 'Vouchers / Finance',
                'seeder' => FinanceDemoDataSeeder::class,
                'depends_on' => ['masters', 'patients'],
                'tables' => [
                    $this->table('pay_voucher_master', 'Payment Voucher', []),
                    $this->table('receive_voucher_master', 'Receive Voucher', []),
                    $this->table('journal_voucher_header', 'Journal Voucher Header', []),
                    $this->table('journal_voucher_detail', 'Journal Voucher Detail', ['finance.journal_voucher_header']),
                    $this->table('cash_denomination_master', 'Cash Denomination', []),
                    $this->table('cash_in_hand_book_master', 'Cash In Hand Book', []),
                    $this->table('emp_adv_return_voucher', 'Employee Advance Return', []),
                    $this->table('adv_scheduling_master', 'Advance Scheduling Master', []),
                    $this->table('adv_scheduling_details', 'Advance Scheduling Details', ['finance.adv_scheduling_master']),
                ],
            ],
            [
                'key' => 'ai',
                'label' => 'AI Assistant Demo',
                'seeder' => AiDemoDataSeeder::class,
                'depends_on' => [],
                'tables' => [
                    $this->table('ai_conversations', 'AI Conversations', []),
                    $this->table('ai_messages', 'AI Messages', ['ai.ai_conversations']),
                    $this->table('ai_audit_logs', 'AI Audit Logs', ['ai.ai_conversations']),
                    $this->table('ai_downloads', 'AI Downloads', []),
                    $this->table('ai_attachments', 'AI Attachments', ['ai.ai_messages']),
                    $this->table('ai_documents', 'AI Documents', []),
                    $this->table('ai_document_versions', 'AI Document Versions', ['ai.ai_documents']),
                    $this->table('ai_document_chunks', 'AI Document Chunks', ['ai.ai_document_versions']),
                    $this->table('ai_document_jobs', 'AI Document Jobs', ['ai.ai_document_versions']),
                    $this->table('ai_usage_events', 'AI Usage Events', []),
                ],
            ],
            [
                'key' => 'messenger',
                'label' => 'Messenger Demo',
                'seeder' => MessengerDemoDataSeeder::class,
                'depends_on' => [],
                'tables' => [
                    $this->table('messenger_conversations', 'Conversations', []),
                    $this->table('messenger_participants', 'Participants', ['messenger.messenger_conversations']),
                    $this->table('messenger_messages', 'Messages', ['messenger.messenger_conversations']),
                    $this->table('messenger_read_states', 'Read States', ['messenger.messenger_messages']),
                    $this->table('messenger_notifications', 'Notifications', ['messenger.messenger_messages']),
                    $this->table('messenger_user_preferences', 'User Preferences', []),
                    $this->table('messenger_attachments', 'Attachments', ['messenger.messenger_messages']),
                    $this->table('messenger_message_reactions', 'Reactions', ['messenger.messenger_messages']),
                    $this->table('messenger_pinned_messages', 'Pinned Messages', ['messenger.messenger_messages']),
                    $this->table('messenger_message_revisions', 'Message Revisions', ['messenger.messenger_messages']),
                    $this->table('messenger_audit_logs', 'Audit Logs', ['messenger.messenger_messages']),
                    $this->table('messenger_ticket_links', 'Ticket Links', ['messenger.messenger_conversations']),
                    $this->table('messenger_group_permissions', 'Group Permissions', ['messenger.messenger_conversations']),
                    $this->table('messenger_retention_policies', 'Retention Policies', []),
                    $this->table('messenger_deletion_requests', 'Deletion Requests', ['messenger.messenger_conversations']),
                    $this->table('messenger_sync_jobs', 'Sync Jobs', []),
                ],
            ],
            [
                'key' => 'system',
                'label' => 'System Demo',
                'seeder' => SystemDemoDataSeeder::class,
                'depends_on' => [],
                'tables' => [
                    $this->table('system_notifications', 'System Notifications', []),
                    $this->table('activity_logs', 'Activity Logs', []),
                    $this->table('user_shortcut_details', 'User Shortcuts', []),
                ],
            ],
        ];
    }

    /** @return array<int,array<string,mixed>> */
    private function masterTables(): array
    {
        $tables = [
            'state_master', 'city_master', 'location_master', 'department_master', 'designation_master', 'relation_master', 'educationtype_master', 'doctype_master', 'bloodgroup_master', 'titleprefix_master', 'bank_master', 'doctor_master', 'itemcategory_master', 'vehicle_master', 'medicinetype_master', 'referenceby_master', 'company_master', 'grade_master', 'leavetype_master', 'item_master', 'supplier_master', 'voucher_particular_master', 'medicine_category_master', 'contacttype_master', 'agency_master', 'monthwise_holiday_master', 'dct_reference_list', 'medicine_master', 'patient_expenses_master', 'ward_master', 'patient_accomodationtype_master', 'patient_receipt_type_master', 'receipt_payment_mode_master', 'jvtype_master', 'voucher_type_master', 'account_master', 'salary_master',
        ];
        $deps = [
            'location_master' => ['masters.state_master'],
            'designation_master' => ['masters.department_master'],
            'dct_reference_list' => ['masters.doctor_master'],
            'medicine_master' => ['masters.medicine_category_master', 'masters.medicinetype_master'],
            'salary_master' => ['masters.grade_master'],
            'item_master' => ['masters.itemcategory_master'],
        ];
        $out = [];
        foreach ($tables as $t) {
            $out[] = $this->table($t, str($t)->replace('_', ' ')->title()->toString(), $deps[$t] ?? []);
        }

        return $out;
    }

    /** @return array<string,mixed> */
    private function table(string $key, string $label, array $dependsOn): array
    {
        return ['key' => $key, 'label' => $label, 'depends_on' => $dependsOn];
    }

    /** @return array<string,mixed> */
    public function status(): array
    {
        $modules = $this->demoModules();
        foreach ($modules as &$module) {
            $module['tables'] = array_map(function (array $table) {
                $table['exists'] = Schema::hasTable($table['key']);
                $table['row_count'] = $table['exists'] ? DB::table($table['key'])->count() : 0;

                return $table;
            }, $module['tables']);
        }
        unset($module);

        return [
            'base_modules' => $this->baseModules(),
            'demo_modules' => $modules,
            'runtime_tables_excluded' => ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'idempotency_keys'],
        ];
    }

    /** @param array<int,string> $moduleKeys */
    public function resolveBaseModules(array $moduleKeys): array
    {
        $all = collect($this->baseModules())->keyBy('key');
        $selected = collect($moduleKeys)->filter(fn ($k) => $all->has($k))->values();
        $resolved = collect();
        $add = function (string $key) use (&$add, $all, $resolved): void {
            if ($resolved->contains($key) || ! $all->has($key)) {
                return;
            }
            foreach (($all[$key]['depends_on'] ?? []) as $dep) {
                $add($dep);
            }
            $resolved->push($key);
        };
        foreach ($selected as $key) {
            $add($key);
        }

        return $resolved->all();
    }

    /**
     * @param  array<int,string>  $moduleKeys
     * @param  array<string,array<int,string>>  $tablesByModule
     * @return array{modules:array<int,string>,tables:array<string,array<int,string>>}
     */
    public function resolveDemoSelection(array $moduleKeys, array $tablesByModule): array
    {
        $all = collect($this->demoModules())->keyBy('key');
        $selectedModules = collect($moduleKeys)->filter(fn ($k) => $all->has($k))->values();
        $resolvedModules = collect();
        $addModule = function (string $key) use (&$addModule, $all, $resolvedModules): void {
            if ($resolvedModules->contains($key) || ! $all->has($key)) {
                return;
            }
            foreach (($all[$key]['depends_on'] ?? []) as $dep) {
                $addModule($dep);
            }
            $resolvedModules->push($key);
        };
        foreach ($selectedModules as $key) {
            $addModule($key);
        }

        $resolvedTables = [];
        foreach ($resolvedModules as $moduleKey) {
            $module = $all[$moduleKey];
            $allowed = collect($module['tables'])->keyBy('key');
            $requested = collect($tablesByModule[$moduleKey] ?? [])->filter(fn ($t) => $allowed->has($t))->values();
            // empty means "all tables in module"
            if ($requested->isEmpty()) {
                $requested = collect($module['tables'])->pluck('key')->values();
            }
            $final = collect();
            $addTable = function (string $tableKey) use (&$addTable, $allowed, $final): void {
                if ($final->contains($tableKey) || ! $allowed->has($tableKey)) {
                    return;
                }
                foreach (($allowed[$tableKey]['depends_on'] ?? []) as $dep) {
                    if (str_contains($dep, '.')) {
                        [, $depTableKey] = explode('.', $dep, 2);
                        if ($allowed->has($depTableKey)) {
                            $addTable($depTableKey);
                        }
                    } else {
                        $addTable($dep);
                    }
                }
                $final->push($tableKey);
            };
            foreach ($requested as $tableKey) {
                $addTable($tableKey);
            }
            $resolvedTables[$moduleKey] = $final->unique()->values()->all();
        }

        // Ensure module/table deps that reference other modules are included.
        foreach ($all as $moduleKey => $module) {
            if (! isset($resolvedTables[$moduleKey])) {
                continue;
            }
            $allowed = collect($module['tables'])->keyBy('key');
            foreach (($resolvedTables[$moduleKey] ?? []) as $tableKey) {
                foreach (($allowed[$tableKey]['depends_on'] ?? []) as $dep) {
                    if (! str_contains($dep, '.')) {
                        continue;
                    }
                    [$depModule, $depTable] = explode('.', $dep, 2);
                    if (! $all->has($depModule)) {
                        continue;
                    }
                    if (! $resolvedModules->contains($depModule)) {
                        $resolvedModules->push($depModule);
                    }
                    $resolvedTables[$depModule] = collect($resolvedTables[$depModule] ?? [])->push($depTable)->unique()->values()->all();
                }
            }
        }

        return ['modules' => $resolvedModules->unique()->values()->all(), 'tables' => $resolvedTables];
    }

    /** @return array<string,mixed> */
    public function runMigrations(): array
    {
        $exit = Artisan::call('migrate', ['--force' => true]);

        return ['exit_code' => $exit, 'output' => trim(Artisan::output())];
    }

    /** @param array<int,string> $moduleKeys @return array<string,mixed> */
    public function runBase(array $moduleKeys): array
    {
        $resolved = $this->resolveBaseModules($moduleKeys);
        $all = collect($this->baseModules())->keyBy('key');
        $results = [];
        foreach ($resolved as $key) {
            $module = $all[$key];
            foreach ($module['seeders'] as $seeder) {
                $exit = Artisan::call('db:seed', ['--class' => $seeder, '--force' => true, '--no-interaction' => true]);
                $results[] = ['module' => $key, 'seeder' => class_basename($seeder), 'exit_code' => $exit, 'output' => trim(Artisan::output())];
            }
        }

        return ['resolved_modules' => $resolved, 'results' => $results];
    }

    /**
     * @param  array<int,string>  $moduleKeys
     * @param  array<string,array<int,string>>  $tablesByModule
     * @return array<string,mixed>
     */
    public function runDemo(array $moduleKeys, array $tablesByModule): array
    {
        $selection = $this->resolveDemoSelection($moduleKeys, $tablesByModule);
        $all = collect($this->demoModules())->keyBy('key');
        $results = [];

        foreach ($selection['modules'] as $moduleKey) {
            $module = $all[$moduleKey] ?? null;
            if (! $module) {
                continue;
            }
            $seederClass = $module['seeder'];
            $seeder = app($seederClass);
            $selectedTables = $selection['tables'][$moduleKey] ?? [];
            $allowed = collect($module['tables'])->pluck('key')->all();
            $selectedTables = collect($selectedTables)->filter(fn ($t) => in_array($t, $allowed, true))->values()->all();
            $tableResults = [];

            if ($seeder instanceof MasterDemoDataSeeder) {
                $tableResults = $seeder->seedAll($selectedTables ?: null);
            } elseif (method_exists($seeder, 'tableHandlers')) {
                $handlers = $seeder->tableHandlers();
                $runKeys = $selectedTables ?: array_keys($handlers);
                foreach ($runKeys as $tableKey) {
                    $handler = $handlers[$tableKey] ?? null;
                    if ($handler && method_exists($seeder, $handler)) {
                        $tableResults[$tableKey] = $seeder->{$handler}();
                    }
                }
            } else {
                $seeder->run();
                $tableResults['all'] = 'ran';
            }

            $results[] = ['module' => $moduleKey, 'seeder' => class_basename($seederClass), 'tables' => $tableResults];
        }

        return ['selection' => $selection, 'results' => $results];
    }
}
