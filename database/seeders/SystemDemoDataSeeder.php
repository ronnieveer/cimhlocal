<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SystemDemoDataSeeder extends Seeder
{
    use SeedsDemoData;
    use WithoutModelEvents;

    public function run(): void
    {
        $this->seedAll();
    }

    /** @return array<string,int> */
    public function seedAll(): array
    {
        $results = [];
        foreach ($this->tableHandlers() as $key => $handler) {
            $results[$key] = $this->{$handler}();
        }

        return $results;
    }

    /** @return array<string,string> */
    public function tableHandlers(): array
    {
        return [
            'system_notifications' => 'seedSystemNotifications',
            'activity_logs' => 'seedActivityLogs',
            'user_shortcut_details' => 'seedUserShortcuts',
        ];
    }

    private function ctx(): array
    {
        $now = now();

        return ['now' => $now, 'userId' => DB::table('users')->value('id') ?? 1];
    }

    public function seedSystemNotifications(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('system_notifications', 'id', [[
            'id' => 1, 'recipient_user_id' => $c['userId'], 'actor_user_id' => $c['userId'], 'module' => 'system', 'event_type' => 'demo.seed', 'severity' => 'info', 'title' => 'Demo notification', 'message' => 'This is a demo system notification.', 'icon' => 'tabler-bell', 'color' => 'primary', 'action_url' => '/myapp', 'action_label' => 'Open', 'entity_type' => 'system', 'entity_id' => '1', 'meta' => json_encode(['demo' => true]), 'dedupe_key' => 'demo-seed-1', 'read_at' => null, 'created_at' => $c['now'], 'updated_at' => $c['now'],
        ]], $c['now']);
    }

    public function seedActivityLogs(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('activity_logs', 'id', [[
            'id' => 1, 'user_id' => $c['userId'], 'action' => 'DEMO_SEED', 'module' => 'SYSTEM', 'entity_type' => 'demo', 'entity_id' => '1', 'description' => 'Demo activity log row', 'old_values' => null, 'new_values' => json_encode(['demo' => true]), 'ip_address' => '127.0.0.1', 'user_agent' => 'Seeder', 'request_id' => 'demo-request-1', 'created_at' => $c['now'],
        ]], $c['now']);
    }

    public function seedUserShortcuts(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('user_shortcut_details', 'shortcutID', [[
            'shortcutID' => 1, 'userID' => $c['userId'], 'title' => 'Demo Shortcut', 'subtitle' => 'Home', 'iconClass' => 'tabler-home', 'routeTo' => '/myapp', 'indexNo' => 1,
        ]], $c['now']);
    }
}
