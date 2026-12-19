<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Organization;
use App\Modules\Billing\Models\Order;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\OrganizationSubscriptionResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillingController extends Controller
{
    public function checkout(Request $request, OrganizationSubscriptionResolver $subscriptions)
    {
        $org = $request->attributes->get('activeOrganization');
        $data = $request->validate(['type' => ['required', 'in:ORGANIZATION_SUBSCRIPTION,COURSE_PURCHASE'],
            'plan_id' => ['required_if:type,ORGANIZATION_SUBSCRIPTION', 'nullable', 'integer'],
            'course_id' => ['required_if:type,COURSE_PURCHASE', 'nullable', 'integer']]);
        if ($data['type'] === 'ORGANIZATION_SUBSCRIPTION') {
            abort_unless($request->user()->hasOrganizationRole($org->id, ['OWNER', 'ADMIN']), 403);

            $order = app(\App\Modules\Billing\Services\OrderCheckoutService::class)
                ->createSubscriptionOrder($org, $request->user(), (int) $data['plan_id']);

            return redirect()->route('web.billing.index')->with('success', 'Pesanan '.$order->order_number.' berhasil dibuat.');
        }

        if ($data['type'] === 'ORGANIZATION_SUBSCRIPTION') {
            abort_unless($request->user()->hasOrganizationRole($org->id, ['OWNER', 'ADMIN']), 403);
            $item = SubscriptionPlan::where('is_active', true)->where('slug', '!=', 'free')->findOrFail($data['plan_id']);
            abort_if((float) $item->price <= 0 || $item->billing_interval_days < 1, 422, 'Paket berbayar harus memiliki harga dan durasi valid.');
            $itemType = 'SUBSCRIPTION_PLAN'; $name = $item->name; $itemId = $item->id;
            $price = $item->price; $currency = $item->currency;
            $metadata = ['billing_interval_days' => $item->billing_interval_days];
        } else {
            abort_unless($request->user()->hasOrganizationRole($org->id, ['STUDENT']), 403);
            $item = Course::where('organization_id', $org->id)->where('status', 'PUBLISHED')->where('visibility', 'PUBLIC')->findOrFail($data['course_id']);
            abort_if((float) $item->price <= 0, 422);
            abort_if($item->enrollments()->where('user_id', $request->user()->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists(), 409);
            $itemType = 'COURSE'; $name = $item->title; $itemId = $item->id;
            $price = (float) $item->price; $currency = $item->currency; $metadata = ['course_id' => $item->id];
        }
        $order = DB::transaction(function () use ($org, $request, $data, $itemType, $name, $itemId, $price, $currency, $metadata, $subscriptions) {
            Organization::whereKey($org->id)->lockForUpdate()->firstOrFail();
            if ($data['type'] === 'COURSE_PURCHASE') {
                $subscription = $subscriptions->current($org);
                abort_unless($subscription?->hasAccess(), 402, 'Langganan organisasi aktif diperlukan.');
                $course = Course::where('organization_id', $org->id)->lockForUpdate()->findOrFail($itemId);
                abort_if((float) $course->price <= 0, 422);
                abort_if($course->enrollments()->where('user_id', $request->user()->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists(), 409);
                $name = $course->title; $price = $course->price; $currency = $course->currency;
                $metadata = ['course_id' => $course->id];
            } else {
                $item = SubscriptionPlan::where('is_active', true)->lockForUpdate()->findOrFail($itemId);
                $name = $item->name; $price = $item->price; $currency = $item->currency;
                $metadata = ['billing_interval_days' => $item->billing_interval_days];
            }
            abort_unless(
                $currency === 'IDR' && (float) $price >= 1 && (float) $price === (float) (int) $price,
                422,
                'Metode pembayaran saat ini hanya mendukung nominal IDR bilangan bulat.'
            );

            $pendingQuery = Order::where('organization_id', $org->id)->where('type', $data['type'])
                ->where('status', 'PENDING')->where('expires_at', '>', now());

            if ($data['type'] === 'ORGANIZATION_SUBSCRIPTION') {
                // A subscription checkout is organization-wide, not user-specific.
                $pendingQuery->whereHas('items', fn ($q) => $q->where('item_type', 'SUBSCRIPTION_PLAN'));
            } else {
                $pendingQuery->where('user_id', $request->user()->id)
                    ->whereHas('items', fn ($q) => $q->where('item_type', $itemType)->where('item_id', $itemId));
            }

            abort_if($pendingQuery->exists(), 409, 'Pesanan yang belum dibayar untuk item ini masih tersedia.');
            $order = Order::create(['order_number' => 'LMS-'.now()->format('Ymd').'-'.Str::upper(Str::random(10)),
                'organization_id' => $org->id, 'user_id' => $request->user()->id, 'type' => $data['type'], 'status' => 'PENDING',
                'currency' => $currency, 'subtotal' => $price, 'discount_total' => 0, 'total' => $price, 'expires_at' => now()->addHours(24)]);
            $order->items()->create(['item_type' => $itemType, 'item_id' => $itemId, 'name' => $name, 'quantity' => 1, 'unit_price' => $price, 'total' => $price, 'metadata' => $metadata]);
            $order->invoice()->create(['invoice_number' => 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(10)), 'status' => 'UNPAID',
                'currency' => $currency, 'subtotal' => $price, 'discount_total' => 0, 'total' => $price, 'issued_at' => now(), 'due_at' => now()->addHours(24)]);
            $order->payments()->create(['status' => 'PENDING', 'currency' => $currency, 'amount' => $price, 'expires_at' => now()->addHours(24)]);
            return $order;
        });
        return redirect()->route('web.billing.index')->with('success', 'Pesanan '.$order->order_number.' berhasil dibuat.');
    }
}
