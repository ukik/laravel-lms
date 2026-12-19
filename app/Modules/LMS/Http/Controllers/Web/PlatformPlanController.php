<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\LMS\Models\OrganizationSubscription;
use App\Modules\LMS\Models\SubscriptionPlan;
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

        return view('lms.platform.plans', compact('plans', 'subscriptions'));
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
        $data = $this->validated($request, $record->id);
        abort_unless(($record->slug === 'free') === ($data['slug'] === 'free'), 422, 'The Free plan slug is reserved and cannot be changed.');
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

        $record->update([
            'limit_overrides' => $limits ?: null,
            'feature_overrides' => $features ?: null,
        ]);

        return back()->with('success', 'Pengecualian organisasi berhasil diperbarui.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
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
        ]);

        $features = json_decode($data['features_json'] ?? '{}', true);
        $limits = json_decode($data['limits_json'] ?? '{}', true);
        abort_unless(is_array($features) && is_array($limits), 422, 'Fitur dan kuota harus berupa JSON object.');

        unset($data['features_json'], $data['limits_json']);
        foreach ($limits as $key => $value) {
            abort_unless(is_string($key) && preg_match('/^[a-z][a-z0-9_]*$/', $key)
                && ($value === null || (is_int($value) && $value >= 0)), 422, 'Format kuota tidak valid.');
        }
        foreach ($features as $key => $value) {
            abort_unless(is_string($key) && preg_match('/^[a-z][a-z0-9_]*$/', $key) && is_bool($value), 422, 'Format fitur tidak valid.');
        }

        $data['features'] = $features;
        $data['limits'] = $limits;
        $data['max_members'] = $limits['max_members'] ?? null;
        $data['max_courses'] = $limits['max_courses'] ?? null;
        $data['is_active'] = $request->boolean('is_active');
        $data['is_permanent'] = $request->boolean('is_permanent');

        if (($data['slug'] ?? null) === 'free') {
            $data['price'] = 0;
            $data['billing_interval_days'] = 0;
            $data['is_permanent'] = true;
            $data['is_active'] = true;
        } else {
            abort_unless(! $data['is_permanent'] && (int) $data['billing_interval_days'] > 0, 422, 'Paket berbayar harus memiliki durasi lebih dari 0 hari dan tidak boleh permanen.');
        }

        return $data;
    }
}
