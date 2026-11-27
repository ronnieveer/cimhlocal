<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Optimistic-concurrency update that writes ONLY the columns whose values
 * actually changed - never a blind full-payload UPDATE.
 *
 * Rules honoured:
 *  - zero business changes  -> no UPDATE at all (audit fields untouched);
 *  - modified_datetime is set whenever any business field changed;
 *  - modified_user is written ONLY when it differs from the actor's id
 *    ("who is responsible for the latest modification");
 *  - the version is bumped by the server and matched against the version the
 *    client snapshot was loaded with (WHERE pk AND version = ?), so a stale
 *    edit can never overwrite a newer one;
 *  - audit/token columns are server-controlled - never read from the client.
 */
class OptimisticRecordUpdater
{
    /**
     * @param  array<string, mixed>  $incoming  validated editable-field values
     * @param  array<int, string>  $editableFields  columns and attribute names
     *                                              that may be compared and written
     * @return array{changed: bool, conflict: bool, record: Model, changes: array{old: array, new: array}}
     */
    public function update(
        Model $model,
        array $incoming,
        array $editableFields,
        int $expectedVersion,
        int $userId,
        string $modifiedByColumn = 'modifiedUser',
        string $modifiedAtColumn = 'modifiedDateTime',
        string $versionColumn = 'version',
    ): array {
        // 1. Determine which editable values differ from the stored record.
        $old = [];
        $new = [];

        foreach ($editableFields as $field) {
            $incomingValue = $incoming[$field] ?? null;
            $storedValue = $model->getAttribute($field);

            if ($this->normalize($incomingValue) !== $this->normalize($storedValue)) {
                $old[$field] = $storedValue;
                $new[$field] = $incomingValue;
            }
        }

        // 2. No real change -> never touch the row, keep its audit fields.
        if ($old === []) {
            return [
                'changed' => false,
                'conflict' => false,
                'record' => $model,
                'changes' => ['old' => [], 'new' => []],
            ];
        }

        // 3. Build the controlled payload: changed columns + audit fields the
        //    server owns. modified_user is included only when required.
        $payload = [
            ...$new,
            $modifiedAtColumn => now(),
        ];

        if ((int) $model->getAttribute($modifiedByColumn) !== $userId) {
            $payload[$modifiedByColumn] = $userId;
        }

        // 4. Atomic conditional update: succeeds only if the record is still
        //    at the version the client snapshot loaded. MySQL guarantees the
        //    single-row compare-and-swap without an explicit transaction.
        $affected = DB::table($model->getTable())
            ->where($model->getKeyName(), $model->getKey())
            ->where($versionColumn, $expectedVersion)
            ->update([
                ...$payload,
                $versionColumn => DB::raw($versionColumn.' + 1'),
            ]);

        // 5. No row matched -> the record was modified (or removed/re-flagged)
        //    while the user was editing. Never overwrite the newer state.
        if ($affected === 0) {
            return [
                'changed' => true,
                'conflict' => true,
                'record' => $model,
                'changes' => ['old' => $old, 'new' => $new],
            ];
        }

        $model->refresh();

        return [
            'changed' => true,
            'conflict' => false,
            'record' => $model,
            'changes' => ['old' => $old, 'new' => $new],
        ];
    }

    /**
     * Value normalization for comparison: treat null and empty string as
     * equivalent (the CIMH nullable-text convention), leave scalars as-is.
     */
    private function normalize(mixed $value): mixed
    {
        return ($value === null || $value === '') ? null : $value;
    }
}
