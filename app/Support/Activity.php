<?php

namespace App\Support;

use App\Models\ActivityLog;

class Activity
{
    /** Write an entry to the admin activity / audit log. */
    public static function log(?string $actorId, string $action, ?string $entityType = null, ?string $entityId = null, ?array $details = null): void
    {
        ActivityLog::create([
            'actor_id' => $actorId, 'action' => $action, 'entity_type' => $entityType, 'entity_id' => $entityId,
            'details' => $details, 'ip' => request()?->ip(),
        ]);
    }
}
