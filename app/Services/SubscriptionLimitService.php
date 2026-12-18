<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use Illuminate\Http\Exceptions\HttpResponseException;

class SubscriptionLimitService
{
    public function ensureCanAddMember(Organization $organization): void
    {
        $currentCount = $organization->members()
            ->wherePivot('status', 'ACTIVE')
            ->count();

        $this->ensureWithinLimit($organization, 'max_members', $currentCount, 'member');
    }

    public function ensureCanCreateCourse(Organization $organization): void
    {
        $currentCount = Course::where('organization_id', $organization->id)->count();

        $this->ensureWithinLimit($organization, 'max_courses', $currentCount, 'course');
    }

    private function ensureWithinLimit(
        Organization $organization,
        string $limitColumn,
        int $currentCount,
        string $label
    ): void {
        $subscription = OrganizationSubscription::where('organization_id', $organization->id)
            ->whereIn('status', ['ACTIVE', 'CANCELLED'])
            ->with('plan')
            ->latest('id')
            ->first();

        if (! $subscription || ! $subscription->hasAccess()) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'An active organization subscription is required.',
                'data' => ['subscription_status' => $subscription?->status ?? 'NONE'],
            ], 402));
        }

        $limit = $subscription->plan?->{$limitColumn};

        // A null limit means unlimited for this resource.
        if ($limit !== null && $currentCount >= $limit) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Your subscription plan has reached its ' . $label . ' limit.',
                'data' => [
                    'resource' => $label,
                    'current' => $currentCount,
                    'limit' => (int) $limit,
                    'plan' => $subscription->plan?->name,
                ],
            ], 402));
        }
    }
}
