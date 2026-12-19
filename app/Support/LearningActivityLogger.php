<?php

namespace App\\Support;

use App\\Models\\ActivityLog;
use Illuminate\\Http\\Request;
use Illuminate\\Database\\Eloquent\\Model;

class LearningActivityLogger
{
    public static function record(Request $request, int $organizationId, Model $subject, string $event, string $description, ?array $oldValues = null, ?array $newValues = null): void
    {
        ActivityLog::create([
            'organization_id' => $organizationId,
            'actor_id' => $request->user()->id,
            'subject_type' => $subject::class,
            'subject_id' => (string) $subject->getKey(),
            'event' => $event,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'url' => $request->fullUrl(),
        ]);
    }
}
