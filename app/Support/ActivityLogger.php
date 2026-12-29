<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class ActivityLogger
{
    public static function log(string $action, ?string $entityType = null, ?int $entityId = null, array|string|null $details = null): void
    {
        $user = Auth::user();
        if (is_array($details)) {
            $details = json_encode($details);
        }

        ActivityLog::query()->create([
            'user_id' => $user?->id,
            'username' => $user?->username ?? 'Guest',
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => $details,
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 255),
        ]);
    }
}
