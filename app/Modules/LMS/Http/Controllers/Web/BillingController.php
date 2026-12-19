<?php

namespace App\\Modules\\LMS\\Http\\Controllers\\Web;

use App\\Http\\Controllers\\Controller;
use App\\Modules\\Billing\\Services\\OrderCheckoutService;
use Illuminate\\Http\\Request;
use Illuminate\\Validation\\Rule;

class BillingController extends Controller
{
    public function checkout(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');
        $data = $request->validate([
            'type' => ['required', Rule::in(['ORGANIZATION_SUBSCRIPTION'])],
            'plan_id' => ['required', 'integer'],
        ]);

        abort_unless(
            $request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']),
            403,
            'Only organization owners and administrators can purchase a subscription.'
        );

        $order = app(OrderCheckoutService::class)->createSubscriptionOrder(
            $organization,
            $request->user(),
            (int) $data['plan_id']
        );

        return redirect()->route('web.billing.index')
            ->with('success', 'Pesanan '.$order->order_number.' berhasil dibuat.');
    }
}
