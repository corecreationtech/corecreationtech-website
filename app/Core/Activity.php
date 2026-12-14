<?php
declare(strict_types=1);
namespace App\Core;

/** Audit trail: who did what, when (activity_logs). Never throws — logging must not break a request. */
final class Activity
{
    public static function log(string $action, ?string $entity = null, ?string $entityId = null, ?string $desc = null, ?int $userId = null): void
    {
        try {
            Database::insert('activity_logs', [
                'user_id' => $userId ?? Auth::id(), 'action' => str_cut($action, 60), 'entity_type' => $entity, 'entity_id' => $entityId,
                'description' => $desc !== null ? str_cut($desc, 500) : null, 'ip_hash' => ip_hash(), 'user_agent' => user_agent(), 'created_at' => now(),
            ]);
        } catch (\Throwable $e) { error_log('CCT activity log failed: ' . $e->getMessage()); }
    }
}
