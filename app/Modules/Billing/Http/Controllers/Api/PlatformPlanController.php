<?php

namespace App\Modules\Billing\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\OrganizationSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\SubscriptionEntitlementCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlatformPlanController extends Controller
{
    private function authorizePlatform(Request $request): void
    {
        abort_unless((bool) $request->user()?->is_superadmin, 403);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorizePlatform($request);

        return response()->json([
            'success' => true,
            'data' => SubscriptionPlan::withCount('subscriptions')->orderBy('price')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizePlatform($request);
        $data = $this->validated($request);
        abort_if($data['slug'] === 'free', 422, 'The Free plan is system-reserved and already provisioned.');
        $plan = SubscriptionPlan::create($data);

        return response()->json(['success' => true, 'data' => $plan], 201);
    }

    public function update(Request $request, int $plan): JsonResponse
    {
        $this->authorizePlatform($request);
        $record = SubscriptionPlan::findOrFail($plan);
        $data = $this->validated($request, $record->id, true, $record);
        abort_unless(($record->slug === 'free') === (($data['slug'] ?? $record->slug) === 'free'), 422, 'The Free plan slug is reserved and cannot be changed.');
        $record->update($data);

        return response()->json(['success' => true, 'data' => $record->fresh()]);
    }

    public function override(Request $request, int $subscription): JsonResponse
    {
        $this->authorizePlatform($request);
        $record = OrganizationSubscription::findOrFail($subscription);
        $data = $request->validate([
            'limit_overrides' => ['nullable', 'array'],
            'limit_overrides.*' => ['nullable', 'integer', 'min:0'],
            'feature_overrides' => ['nullable', 'array'],
            'feature_overrides.*' => ['required', 'boolean'],
        ]);
        SubscriptionEntitlementCatalog::assertSupported(
            $data['feature_overrides'] ?? [],
            $data['limit_overrides'] ?? []
        );
        $record->update([
            'limit_overrides' => $data['limit_overrides'] ?? null,
            'feature_overrides' => $data['feature_overrides'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'data' => $record->fresh(['organization', 'plan']),
        ]);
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
            'features' => ['sometimes', 'nullable', 'array'],
            'features.*' => ['boolean'],
            'limits' => ['sometimes', 'nullable', 'array'],
            'limits.*' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'is_permanent' => ['sometimes', 'boolean'],
        ]);

        // PATCH mempertahankan konfigurasi yang tidak dikirim; null/array kosong yang dikirim mengosongkannya.
        $features = array_key_exists('features', $data)
            ? ($data['features'] ?? [])
            : ($record?->features ?? []);
        $limits = array_key_exists('limits', $data)
            ? ($data['limits'] ?? [])
            : ($record?->limits ?? []);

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
            abort_unless(! $effective['is_permanent'] && (int) $effective['billing_interval_days'] > 0, 422, 'Paid plans must have a positive billing interval and cannot be permanent.');
        }

        return $data;
    }
}
