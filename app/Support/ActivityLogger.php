<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Request;

class ActivityLogger
{
    public static function log(
        string $action,
        string $description,
        ?User $actor = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $properties = [],
    ): ActivityLog {
        return ActivityLog::create([
            'actor_id' => $actor?->id ?? Request::user()?->id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'description' => $description,
            'properties' => $properties === [] ? null : $properties,
            'ip' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }
}
