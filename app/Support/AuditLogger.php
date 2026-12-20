<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    public static function log(string $action, Model|string $target, ?int $targetId = null, array $meta = []): AuditLog
    {
        $type = is_string($target) ? $target : $target::class;
        $id = is_string($target) ? $targetId : $target->getKey();

        return AuditLog::query()->create([
            'actor_id' => Auth::id(),
            'action' => $action,
            'target_type' => $type,
            'target_id' => $id,
            'meta' => $meta,
            'ip_address' => Request::ip(),
            'created_at' => now(),
        ]);
    }
}
