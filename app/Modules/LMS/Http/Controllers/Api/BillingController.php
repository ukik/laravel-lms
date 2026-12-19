<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Modules\Billing\Models\Order;
use App\Models\Organization;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\OrganizationSubscriptionResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillingController extends Controller
{
    public function checkout(Request $request, OrganizationSubscriptionResolver $subscriptions): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $data = $request->validate([
            'type' => ['required', 'in:ORGANIZATION_SUBSCRIPTION,COURSE_PURCHASE'],
            'plan_id' => ['required_if:type,ORGANIZATION_SUBSCRIPTION', 'nullable', 'integer'],
            'course_id' => ['required_if:type,COURSE_PURCHASE', 'nullable', 'integer'],
        ]);

        $checkout = app(\App\Modules\Billing\Services\OrderCheckoutService::class);

        if ($data['type'] === 'ORGANIZATION_SUBSCRIPTION') {
            abort_unless(
                $request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']),
                403,
                'Only organization owners and administrators can purchase a subscription.'
            );

            $order = $checkout->createSubscriptionOrder(
                $organization,
                $request->user(),
                (int) $data['plan_id']
            );

            return response()->json([
                'success' => true,
                'message' => 'Order created. Select a payment method to continue. Access is granted only after verified payment.',
                'data' => $order,
            ], 201);
        }

        abort_unless(
            $request->user()->hasOrganizationRole($organization->id, ['STUDENT']),
            403,
            'Only active students can purchase a course.'
        );

        $order = $checkout->createOrder(
            $organization,
            $request->user(),
            'COURSE_PURCHASE',
            function () use ($organization, $request, $subscriptions, $data): array {
                $subscription = $subscriptions->current($organization);

                abort_unless(
                    $subscription?->hasAccess(),
                    402,
                    'An active organization subscription is required to purchase paid courses.'
                );

                $course = Course::where('organization_id', $organization->id)
                    ->where('status', 'PUBLISHED')
                    ->where('visibility', 'PUBLIC')
                    ->lockForUpdate()
                    ->findOrFail($data['course_id']);

                abort_if((float) $course->price <= 0, 422, 'Free courses should use the enrollment endpoint.');

                $alreadyEnrolled = $course->enrollments()
                    ->where('user_id', $request->user()->id)
                    ->whereIn('status', ['ACTIVE', 'COMPLETED'])
                    ->exists();

                abort_if($alreadyEnrolled, 409, 'You already have access to this course.');

                return [
                    'item_type' => 'COURSE',
                    'item_id' => $course->id,
                    'name' => $course->title,
                    'price' => $course->price,
                    'currency' => $course->currency,
                    'metadata' => ['course_id' => $course->id],
                ];
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'Order created. Select a payment method to continue. Access is granted only after verified payment.',
            'data' => $order,
        ], 201);
    }
}
