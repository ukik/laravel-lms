<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrganizationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organizations = $request->user()
            ->organizations()
            ->wherePivot('status', 'ACTIVE')
            ->withCount('members')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $organizations,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash', 'unique:organizations,slug'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $slug = $data['slug'] ?? Str::slug($data['name']);

        if (Organization::where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'slug' => ['The organization slug is already in use. Please provide another slug.'],
            ]);
        }

        $organization = Organization::create([
            ...$data,
            'slug' => $slug,
        ]);

        $organization->members()->attach($request->user()->id, [
            'role' => 'OWNER',
            'status' => 'ACTIVE',
            'joined_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Organization created successfully.',
            'data' => $organization,
        ], 201);
    }

    public function show(Request $request, Organization $organization): JsonResponse
    {
        $membership = $request->user()->organizations()
            ->whereKey($organization->id)
            ->wherePivot('status', 'ACTIVE')
            ->first();

        abort_unless($membership, 403, 'You are not an active member of this organization.');

        return response()->json([
            'success' => true,
            'data' => $organization->loadCount('members'),
        ]);
    }

    public function members(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        return response()->json([
            'success' => true,
            'data' => $organization->members()
                ->wherePivot('status', 'ACTIVE')
                ->get(['users.id', 'users.name', 'users.email']),
        ]);
    }
}