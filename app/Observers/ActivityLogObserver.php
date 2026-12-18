<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\AcademicTerm;
use App\Models\Announcement;
use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\AttendanceSession;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Department;
use App\Models\GradeLevel;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\Role;
use App\Models\StudentEnrollment;
use App\Models\StudentGuardian;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class ActivityLogObserver
{
    private array $originalValues = [];

    private const EXCLUDED_ATTRIBUTES = [
        'password',
        'remember_token',
        'token',
        'access_token',
        'refresh_token',
        'secret',
        'api_key',
        'gateway_payload',
        'proof_path',
        'settings',
    ];

    public function created(Model $model): void
    {
        $this->record($model, 'CREATE', [], $this->safeAttributes($model->getAttributes()));
    }

    public function updating(Model $model): void
    {
        $this->originalValues[spl_object_id($model)] = $this->safeAttributes($model->getOriginal());
    }

    public function updated(Model $model): void
    {
        $key = spl_object_id($model);
        $old = $this->originalValues[$key] ?? [];
        unset($this->originalValues[$key]);

        $changes = $this->safeAttributes($model->getChanges());
        $new = Arr::only($changes, array_keys($changes));
        $previous = Arr::only($old, array_keys($new));

        if ($new) {
            $this->record($model, 'UPDATE', $previous, $new);
        }
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'DELETE', $this->safeAttributes($model->getOriginal()), []);
    }

    private function record(Model $model, string $event, array $old, array $new): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        $organizationId = $this->organizationId($model);

        if (! $organizationId) {
            return;
        }

        $request = app()->runningInConsole() ? null : request();

        ActivityLog::create([
            'organization_id' => $organizationId,
            'actor_id' => auth()->id(),
            'subject_type' => $model::class,
            'subject_id' => (string) $model->getKey(),
            'event' => $event,
            'description' => class_basename($model) . ' ' . strtolower($event),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'url' => $request?->fullUrl(),
        ]);
    }

    private function organizationId(Model $model): ?int
    {
        if ($model instanceof Organization) {
            return (int) $model->getKey();
        }

        if ($model->getAttribute('organization_id')) {
            return (int) $model->getAttribute('organization_id');
        }

        if ($model instanceof AcademicTerm) {
            return $model->academicYear()->value('organization_id');
        }

        if ($model instanceof Lesson) {
            return $model->course()->value('organization_id');
        }

        return null;
    }

    private function safeAttributes(array $attributes): array
    {
        return collect($attributes)
            ->except(self::EXCLUDED_ATTRIBUTES)
            ->all();
    }
}