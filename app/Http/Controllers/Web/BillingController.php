<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrganizationSubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');

        $subscription = OrganizationSubscription::where('organization_id', $organization->id)
            ->whereIn('status', ['ACTIVE', 'CANCELLED', 'SUSPENDED', 'EXPIRED'])
            ->with(['plan', 'scheduledPlan'])
            ->latest('id')
            ->first();

        $plans = SubscriptionPlan::where('is_active', true)->orderBy('price')->get();

        $orders = Order::where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id)
            ->with(['items', 'payments'])
            ->latest('id')->paginate(10, ['*'], 'orders_page');

        $invoices = Invoice::whereHas('order', fn ($query) => $query
            ->where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id))
            ->with('order')
            ->latest('id')->paginate(10, ['*'], 'invoices_page');

        return view('billing.index', compact('organization', 'subscription', 'plans', 'orders', 'invoices'));
    }
}
