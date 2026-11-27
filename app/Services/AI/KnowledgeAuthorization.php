<?php

namespace App\Services\AI;

use App\Models\User;
use App\Services\PermissionService;

/**
 * Shared authorization for the knowledge retrieval pipeline.
 *
 * The same rule is applied to both the dense (Qdrant filter) and the sparse
 * (SQL) legs so a non-admin user can never see chunks they are not allowed to:
 *   - administrator  -> unrestricted
 *   - other users    -> visibility=public OR roles matching the user's role
 *                       OR uploaded_by == the user's id
 *
 * Without this, the vector and keyword search would leak unauthorized content.
 */
class KnowledgeAuthorization
{
    public function __construct(private readonly PermissionService $permissions) {}

    public function isAdmin(User $user): bool
    {
        return $this->permissions->isAdmin($user);
    }

    /**
     * Qdrant filter for the dense leg. Empty array = unrestricted (admin).
     *
     * @return array<string, mixed>
     */
    public function qdrantFilter(User $user): array
    {
        if ($this->isAdmin($user)) {
            return [];
        }

        $should = [['key' => 'visibility', 'match' => ['value' => 'public']]];

        $role = $user->role;

        if ($role !== null) {
            $should[] = ['key' => 'roles', 'match' => ['any' => [$role->userRoleName]]];
        }

        $should[] = ['key' => 'uploaded_by', 'match' => ['value' => $user->id]];

        return ['should' => $should, 'minimum_should_match' => 1];
    }

    /**
     * Constrain an Eloquent query builder (over ai_documents) to what this user
     * may read. No-op for admins.
     */
    public function scopeDocuments(User $user, $query): void
    {
        if ($this->isAdmin($user)) {
            return;
        }

        $query->where(function ($q) use ($user) {
            $q->where('ai_documents.visibility', 'public');

            if ($user->role !== null) {
                $q->orWhereJsonContains('ai_documents.roles', $user->role->userRoleName);
            }

            $q->orWhere('ai_documents.uploaded_by', $user->id);
        });
    }
}
