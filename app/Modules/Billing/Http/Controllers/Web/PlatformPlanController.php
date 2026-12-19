<?php

namespace App\Modules\Billing\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\OrganizationSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\SubscriptionEntitlementCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

        return view('billing.platform.plans', compact('plans', 'subscriptions'));
    }

    public function store(Request $request)
    {
        $this->authorizePlatform($request);
        $data = $this->validated($request);
        abort_if($data['slug'] === 'free', 422, 'The Free plan is system-reserved and already provisioned.');
        SubscriptionPlan::create($data);

        return back()->with('success', 'Paket berhasil dibuat.');
    }

    public function update(Request $request, int $plan)
    {
        $this->authorizePlatform($request);
        $record = SubscriptionPlan::findOrFail($plan);
        $data = $this->validated($request, $record->id, true, $record);
        abort_unless(($record->slug === 'free') === (($data['slug'] ?? $record->slug) === 'free'), 422, 'The Free plan slug is reserved and cannot be changed.');
        $record->update($data);

        return back()->with('success', 'Konfigurasi paket berhasil diperbarui.');
    }

    public function override(Request $request, int $subscription)
    {
        $this->authorizePlatform($request);
        $record = OrganizationSubscription::findOrFail($subscription);
        $data = $request->validate([
            'limit_overrides_json' => ['nullable', 'json'],
            'feature_overrides_json' => ['nullable', 'json'],
        ]);

        $limits = json_decode($data['limit_overrides_json'] ?? '{}', true);
        $features = json_decode($data['feature_overrides_json'] ?? '{}', true);
        abort_unless(is_array($limits) && is_array($features), 422, 'Override harus berupa JSON object yang valid.');
        foreach ($limits as $key => $value) {
            abort_unless(is_string($key) && preg_match('/^[a-z][a-z0-9_]*$/', $key)
                && ($value === null || (is_int($value) && $value >= 0)), 422, 'Nilai kuota override tidak valid.');
        }
        foreach ($features as $key => $value) {
            abort_unless(is_string($key) && preg_match('/^[a-z][a-z0-9_]*$/', $key) && is_bool($value), 422, 'Nilai fitur override tidak valid.');
        }

        SubscriptionEntitlementCatalog::assertSupported($features, $limits);
        $record->update([
            'limit_overrides' => $limits ?: null,
            'feature_overrides' => $features ?: null,
        ]);

        return back()->with('success', 'Pengecualian organisasi berhasil diperbarui.');
    }

    private function validated(Request $request, ?int $ignoreId = null, bool $partial = false, ?SubscriptionPlan $record = null): array
    {
        $required = $partial ? ['sometimes', 'required'] : ['required'];
        $data = $request->validate([
            'name' => [...$required, 'string', 'max:120'],
            'slug' => [...$required, 'alpha_dash', 'max:120', Rule::unique('subscription_plans', 'slug')->ignore($ignoreId)],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'price' => [...$required, 'numeric', 'min:0'],
            'currency' => [...$required, 'in:IDR'],
            'billing_interval_days' => [...$required, 'integer', 'min:0'],
            'features_json' => ['sometimes', 'nullable', 'json'],
            'limits_json' => ['sometimes', 'nullable', 'json'],
            'is_active' => ['sometimes', 'boolean'],
            'is_permanent' => ['sometimes', 'boolean'],
        ]);

        // PATCH mempertahankan JSON yang tidak dikirim; JSON kosong/null yang dikirim berarti mengosongkan konfigurasi.
        $features = array_key_exists('features_json', $data)
            ? json_decode($data['features_json'] ?? '{}', true)
            : ($record?->features ?? []);
        $limits = array_key_exists('limits_json', $data)
            ? json_decode($data['limits_json'] ?? '{}', true)
            : ($record?->limits ?? []);

        abort_unless(is_array($features) && is_array($limits), 422, 'Fitur dan kuota harus berupa JSON object.');

        unset($data['features_json'], $data['limits_json']);
        foreach ($limits as $key => $value) {
            abort_unless(is_string($key) && preg_match('/^[a-z][a-z0-9_]*$/', $key)
                && ($value === null || (is_int($value) && $value >= 0)), 422, 'Format kuota tidak valid.');
        }
        foreach ($features as $key => $value) {
            abort_unless(is_string($key) && preg_match('/^[a-z][a-z0-9_]*$/', $key) && is_bool($value), 422, 'Format fitur tidak valid.');
        }

        SubscriptionEntitlementCatalog::assertSupported($features, $limits);
        $data['features'] = $features;
        $data['limits'] = $limits;
        $data['max_members'] = $limits['max_members'] ?? null;
        $data['max_courses'] = $limits['max_courses'] ?? null;
        $data['is_active'] = array_key_exists('is_active', $data)
            ? $request->boolean('is_active')
            : ($record?->is_active ?? $request->boolean('is_active'));
        $data['is_permanent'] = array_key_exists('is_permanent', $data)
            ? $request->boolean('is_permanent')
            : ($record?->is_permanent ?? $request->boolean('is_permanent'));

        $effective = array_merge($record?->only([
            'slug', 'price', 'billing_interval_days', 'is_permanent',
        ]) ?? [], $data);

        if (($effective['slug'] ?? null) === 'free') {
            $data['price'] = 0;
            $data['billing_interval_days'] = 0;
            $data['is_permanent'] = true;
            $data['is_active'] = true;
        } else {
            abort_unless(! $effective['is_permanent'] && (int) $effective['billing_interval_days'] > 0, 422, 'Paket berbayar harus memiliki durasi lebih dari 0 hari dan tidak boleh permanen.');
        }

        return $data;
    }
}
