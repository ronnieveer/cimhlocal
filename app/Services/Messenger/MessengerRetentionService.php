<?php

namespace App\Services\Messenger;

use App\Models\MessengerRetentionPolicy;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class MessengerRetentionService
{
    public function __construct(private readonly MessengerAuditService $audit) {}

    public function list(): Collection
    {
        return MessengerRetentionPolicy::query()->orderBy('name')->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(User $user, array $data, ?MessengerRetentionPolicy $policy = null): MessengerRetentionPolicy
    {
        $payload = [
            'name' => $data['name'],
            'applies_to_type' => $data['applies_to_type'],
            'message_retention_days' => (int) ($data['message_retention_days'] ?? 0),
            'attachment_retention_days' => (int) ($data['attachment_retention_days'] ?? 0),
            'revision_retention_days' => (int) ($data['revision_retention_days'] ?? 0),
            'delete_on_conversation_delete' => (bool) ($data['delete_on_conversation_delete'] ?? true),
            'legal_hold' => (bool) ($data['legal_hold'] ?? false),
            'backup_delete_after_days' => (int) ($data['backup_delete_after_days'] ?? 0),
        ];

        if ($policy) {
            $policy->update($payload);
            $this->audit->log($user, 'messenger.retention.updated', 'success', 'retention_policy', $policy->id);

            return $policy->fresh();
        }

        $policy = MessengerRetentionPolicy::create($payload);
        $this->audit->log($user, 'messenger.retention.created', 'success', 'retention_policy', $policy->id);

        return $policy;
    }

    public function delete(User $user, MessengerRetentionPolicy $policy): void
    {
        $id = $policy->id;
        $policy->delete();
        $this->audit->log($user, 'messenger.retention.deleted', 'success', 'retention_policy', $id);
    }

    public static function allowedMessageRetentionDays(): array
    {
        return [1, 7, 15, 30, 90, 180, 365, 730];
    }
}
