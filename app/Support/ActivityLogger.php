<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function record(string $action, string $type, string $entity, int $entityId): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'type_action' => $type,
            'entity_type' => $entity,
            'entity_id' => $entityId,
            'date_action' => now(),
        ]);
    }
}
