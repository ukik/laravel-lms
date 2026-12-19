<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Organization;
use App\Modules\LMS\Models\VideoAsset;
use App\Modules\Billing\Services\OrganizationSubscriptionResolver;
use App\Modules\Billing\Services\SubscriptionEntitlementService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

class SubscriptionLimitService
{
    public function __construct(
        private readonly SubscriptionEntitlementService $entitlements,
        private readonly OrganizationSubscriptionResolver $subscriptions,
    ) {
    }

    public function ensureCanAddMember(Organization $organization): void
    {
        $subscription = $this->subscription($organization);
        $currentCount = $organization->members()->wherePivot('status', 'ACTIVE')->count();
        $this->ensureWithinLimit($subscription, 'max_members', $currentCount, 1, 'member');
    }

    public function ensureCanCreateCourse(Organization $organization): void
    {
        $subscription = $this->subscription($organization);
        $currentCount = Course::where('organization_id', $organization->id)->count();
        $this->ensureWithinLimit($subscription, 'max_courses', $currentCount, 1, 'course');
    }

    public function ensureCanUploadAttachment(Organization $organization, int $fileSize): void
    {
        $subscription = $this->subscription($organization);
        $this->ensureFileSize($subscription, 'max_attachment_size_mb', $fileSize, 'attachment');

        $attachmentCount = DB::table('attachments')
            ->where('organization_id', $organization->id)->count();
        $this->ensureWithinLimit($subscription, 'max_attachments', $attachmentCount, 1, 'attachment');

        $mediaCount = $attachmentCount + DB::table('video_assets')
            ->where('organization_id', $organization->id)->count();
        $this->ensureWithinLimit($subscription, 'max_media_files', $mediaCount, 1, 'media file');

        $this->ensureStorageCapacity($organization, $subscription, $fileSize);
    }

    public function ensureCanUploadVideo(
        Organization $organization,
        int $fileSize,
        ?VideoAsset $replacing = null
    ): void {
        $subscription = $this->subscription($organization);
        $this->ensureFileSize($subscription, 'max_video_size_mb', $fileSize, 'video');

        $videoQuery = DB::table('video_assets')->where('organization_id', $organization->id);
        $videoCount = (clone $videoQuery)->count();
        $this->ensureWithinLimit(
            $subscription,
            'max_video_assets',
            $videoCount,
            $replacing ? 0 : 1,
            'video asset'
        );

        $attachmentCount = DB::table('attachments')
            ->where('organization_id', $organization->id)->count();
        $mediaCount = $attachmentCount + $videoCount;
        $this->ensureWithinLimit(
            $subscription,
            'max_media_files',
            $mediaCount,
            $replacing ? 0 : 1,
            'media file'
        );

        $this->ensureStorageCapacity(
            $organization,
            $subscription,
            $fileSize,
            (int) ($replacing?->size ?? 0)
        );
    }

    private function subscription(Organization $organization)
    {
        $subscription = $this->subscriptions->current($organization);

        if (! $subscription || ! $subscription->hasAccess()) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'An active organization subscription is required.',
                'data' => ['subscription_status' => $subscription?->effective_status ?? 'NONE'],
            ], 402));
        }

        return $subscription;
    }

    private function ensureWithinLimit(
        $subscription,
        string $limitKey,
        int $currentCount,
        int $incomingCount,
        string $label
    ): void {
        $limit = $this->entitlements->limit($subscription, $limitKey);

        // A null limit means unlimited for this resource.
        if ($limit !== null && ($currentCount + $incomingCount) > $limit) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Your subscription plan has reached its ' . $label . ' limit.',
                'data' => [
                    'resource' => $label,
                    'current' => $currentCount,
                    'requested' => $incomingCount,
                    'limit' => $limit,
                    'plan' => $this->entitlements->plan($subscription)?->name,
                ],
            ], 402));
        }
    }

    private function ensureFileSize($subscription, string $limitKey, int $fileSize, string $label): void
    {
        $limitMb = $this->entitlements->limit($subscription, $limitKey);
        $fileLimitBytes = $limitMb === null ? null : $limitMb * 1024 * 1024;

        if ($fileLimitBytes !== null && $fileSize > $fileLimitBytes) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'The ' . $label . ' exceeds your subscription upload size limit.',
                'data' => [
                    'resource' => $label,
                    'file_size_bytes' => $fileSize,
                    'limit_mb' => $limitMb,
                ],
            ], 413));
        }
    }

    private function ensureStorageCapacity(
        Organization $organization,
        $subscription,
        int $incomingBytes,
        int $replacedBytes = 0
    ): void {
        $limitMb = $this->entitlements->limit($subscription, 'max_storage_mb');

        if ($limitMb === null) {
            return;
        }

        $attachmentBytes = (int) DB::table('attachments')
            ->where('organization_id', $organization->id)->sum('size');
        $videoBytes = (int) DB::table('video_assets')
            ->where('organization_id', $organization->id)->sum('size');
        $currentBytes = max(0, $attachmentBytes + $videoBytes - $replacedBytes);
        $limitBytes = $limitMb * 1024 * 1024;

        if (($currentBytes + $incomingBytes) > $limitBytes) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Your organization has reached its total storage limit.',
                'data' => [
                    'current_bytes' => $currentBytes,
                    'requested_bytes' => $incomingBytes,
                    'limit_mb' => $limitMb,
                ],
            ], 402));
        }
    }
}
