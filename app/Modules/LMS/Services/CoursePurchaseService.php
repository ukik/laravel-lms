<?php

namespace App\Modules\LMS\Services;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CoursePurchaseService
{
    /**
     * Called only after a trusted payment integration has marked the order PAID.
     */
    public function activateFromPaidOrder(Order $order): CourseEnrollment
    {
        return DB::transaction(function () use ($order): CourseEnrollment {
            $order = Order::whereKey($order->id)
                ->lockForUpdate()
                ->with('items')
                ->firstOrFail();

            if ($order->status !== 'PAID' || $order->type !== 'COURSE_PURCHASE') {
                throw ValidationException::withMessages([
                    'order' => 'Only a paid course purchase order can be fulfilled.',
                ]);
            }

            $item = $order->items->firstWhere('item_type', 'COURSE');

            if (! $item || ! $item->item_id) {
                throw ValidationException::withMessages([
                    'order' => 'Course purchase item was not found.',
                ]);
            }

            // Lock the course to serialize fulfillment for the same course.
            $course = Course::where('organization_id', $order->organization_id)
                ->lockForUpdate()
                ->findOrFail($item->item_id);

            $purchaser = User::query()->find($order->user_id);
            $isActiveStudent = $purchaser?->hasOrganizationRole($order->organization_id, ['STUDENT']) ?? false;

            if (! $isActiveStudent) {
                throw ValidationException::withMessages([
                    'user' => 'The purchaser is no longer an active student in this organization.',
                ]);
            }

            $enrollment = CourseEnrollment::firstOrNew([
                'course_id' => $course->id,
                'user_id' => $order->user_id,
            ]);

            if ($enrollment->exists && (int) $enrollment->organization_id !== (int) $order->organization_id) {
                throw ValidationException::withMessages([
                    'enrollment' => 'The existing course enrollment belongs to another organization.',
                ]);
            }

            if (! $enrollment->exists || ! in_array($enrollment->status, ['ACTIVE', 'COMPLETED'], true)) {
                $enrollment->fill([
                    'organization_id' => $order->organization_id,
                    'status' => 'ACTIVE',
                    'enrolled_at' => now(),
                    'completed_at' => null,
                ]);
                $enrollment->save();
            }

            return $enrollment->fresh(['course']);
        });
    }

    /**
     * Revoke course access after Billing records an external payment reversal.
     */
    public function cancelForReversedOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::whereKey($order->id)->lockForUpdate()->with('items')->firstOrFail();

            if ($order->type !== 'COURSE_PURCHASE') {
                return;
            }

            $item = $order->items->firstWhere('item_type', 'COURSE');

            if (! $item) {
                return;
            }

            CourseEnrollment::where('organization_id', $order->organization_id)
                ->where('course_id', $item->item_id)
                ->where('user_id', $order->user_id)
                ->update([
                    'status' => 'CANCELLED',
                    'completed_at' => null,
                ]);
        });
    }
}