<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContentReaction;
use App\Models\Course;
use App\Models\CourseDiscussion;
use App\Models\CourseDiscussionReply;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentReactionController extends Controller
{
    public function store(Request $request, string $type, int $id): JsonResponse
    {
        [$target, $courseId] = $this->target($request, $type, $id);
        $organization = $request->attributes->get('activeOrganization');
        $this->authorizeCourseAccess($request, $organization->id, $courseId);

        ContentReaction::firstOrCreate([
            'organization_id' => $organization->id,
            'user_id' => $request->user()->id,
            'reactable_type' => $target->getMorphClass(),
            'reactable_id' => $target->getKey(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Reaction saved.',
            'data' => [
                'reacted' => true,
                'reactions_count' => ContentReaction::where('organization_id', $organization->id)
                    ->where('reactable_type', $target->getMorphClass())->where('reactable_id', $target->getKey())->count(),
            ],
        ]);
    }

    public function destroy(Request $request, string $type, int $id): JsonResponse
    {
        [$target, $courseId] = $this->target($request, $type, $id);
        $organization = $request->attributes->get('activeOrganization');
        $this->authorizeCourseAccess($request, $organization->id, $courseId);

        ContentReaction::where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id)
            ->where('reactable_type', $target->getMorphClass())
            ->where('reactable_id', $target->getKey())->delete();

        return response()->json([
            'success' => true,
            'message' => 'Reaction removed.',
            'data' => [
                'reacted' => false,
                'reactions_count' => ContentReaction::where('organization_id', $organization->id)
                    ->where('reactable_type', $target->getMorphClass())->where('reactable_id', $target->getKey())->count(),
            ],
        ]);
    }

    private function target(Request $request, string $type, int $id): array
    {
        $organizationId = $request->attributes->get('activeOrganization')->id;

        $target = match ($type) {
            'lessons' => Lesson::where('status', 'PUBLISHED')
                ->whereHas('course', fn ($query) => $query->where('organization_id', $organizationId)->where('status', 'PUBLISHED'))
                ->findOrFail($id),
            'discussions' => CourseDiscussion::where('organization_id', $organizationId)->where('status', '!=', 'HIDDEN')
                ->whereHas('course', fn ($query) => $query->where('organization_id', $organizationId)->where('status', 'PUBLISHED'))->findOrFail($id),
            'replies' => CourseDiscussionReply::whereHas('discussion', fn ($query) => $query
                ->where('organization_id', $organizationId)->where('status', '!=', 'HIDDEN')
                ->whereHas('course', fn ($course) => $course->where('organization_id', $organizationId)->where('status', 'PUBLISHED')))->findOrFail($id),
            default => abort(404),
        };

        $courseId = match (true) {
            $target instanceof Lesson => $target->course_id,
            $target instanceof CourseDiscussion => $target->course_id,
            default => $target->discussion->course_id,
        };

        return [$target, $courseId];
    }

    private function authorizeCourseAccess(Request $request, int $organizationId, int $courseId): void
    {
        $user = $request->user();
        $student = $user->hasOrganizationRole($organizationId, ['STUDENT'])
            && CourseEnrollment::where('organization_id', $organizationId)->where('course_id', $courseId)
                ->where('user_id', $user->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists();
        $teacher = $user->hasOrganizationRole($organizationId, ['TEACHER'])
            && Course::where('organization_id', $organizationId)->whereKey($courseId)
                ->whereHas('teacherAssignment', fn ($query) => $query->where('teacher_id', $user->id)
                    ->where('organization_id', $organizationId)->where('status', 'ACTIVE'))->exists();

        abort_unless($student || $teacher || $user->hasOrganizationRole($organizationId, ['OWNER', 'ADMIN']), 403);
    }
}
