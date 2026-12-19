<?php

namespace App\\Modules\\LMS\\Http\\Controllers\\Web;

use App\\Http\\Controllers\\Controller;
use App\\Modules\\LMS\\Models\\OrganizationSubscription;
use App\\Modules\\LMS\\Models\\SubscriptionPlan;
use Illuminate\\Http\\Request;
use Illuminate\\Validation\\Rule;

class PlatformPlanController extends Controller
{
    private function authorizePlatform(Request $request): void
    {
        abort_unless((bool) $request->user()?->is_superadmin, 403);
    }

    public function index(Request $request)
    {
        $this->authorizePlatform($request);
        $plans = SubscriptionPlan::withCount('subscriptions')->orderBy('price')->get();
        $subscriptions = OrganizationSubscription::with(['organization:id,name', 'plan:id,name,slug'])
            ->whereIn('status', ['ACTIVE', 'CANCELLED'])
            ->latest('id')->paginate(20);

        return view('lms.platform.plans', compact('plans', 'subscriptions'));
    }

    public function store(Request $request)
    {
        $this->authorizePlatform($request);
        $data = $this->validated($request);
        SubscriptionPlan::create($data);

        return back()->with('success', 'Paket berhasil dibuat.');
    }

    public function update(Request $request, int $plan)
    {
        $this->authorizePlatform($request);
        $record = SubscriptionPlan::findOrFail($plan);
        $data = $this->validated($request, $record->id);
        $record->update($data);

        return back()->with('success', 'Konfigurasi paket berhasil diperbarui.');
    }

    public function override(Request $request, int $subscription)
    {
        $this->authorizePlatform($request);
        $record = OrganizationSubscription::findOrFail($subscription);
        $data = $request->validate([
            'limit_overrides' => ['nullable', 'array'],
            'limit_overrides.*' => ['nullable', 'integer', 'min:0'],
            'feature_overrides' => ['nullable', 'array'],
            'feature_overrides.*' => ['required', 'boolean'],
        ]);

        $record->update([
            'limit_overrides' => $data['limit_overrides'] ?? null,
            'feature_overrides' => $data['feature_overrides'] ?? null,
        ]);

        return back()->with('success', 'Pengecualian organisasi berhasil diperbarui.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'alpha_dash', 'max:120', Rule::unique('subscription_plans', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'billing_interval_days' => ['required', 'integer', 'min:0'],
            'features_json' => ['nullable', 'json'],
            'limits_json' => ['nullable', 'json'],
            'is_active' => ['sometimes', 'boolean'],
            'is_permanent' => ['sometimes', 'boolean'],
        ]) + [
            'features' => json_decode($request->input('features_json', '{}'), true) ?: [],
            'limits' => json_decode($request->input('limits_json', '{}'), true) ?: [],
            'is_active' => $request->boolean('is_active'),
            'is_permanent' => $request->boolean('is_permanent'),
        ];
    }
}
