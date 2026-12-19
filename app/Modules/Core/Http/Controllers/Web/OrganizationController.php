<?php

namespace App\Modules\Core\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizationController extends Controller
{
    public function index(Request $request)
    {
        $organizations = $request->user()->organizations()
            ->wherePivot('status', 'ACTIVE')
            ->withCount('members')
            ->get();

        return view('core.organizations.index', compact('organizations'));
    }

    public function show(Request $request, int $organization)
    {
        $model = $request->user()->organizations()
            ->wherePivot('status', 'ACTIVE')
            ->whereKey($organization)
            ->withCount('members')
            ->firstOrFail();

        return view('core.organizations.show', compact('model'));
    }

    private function ownedOrganization(Request $request, int $id): Organization
    {
        $organization = $request->user()->organizations()
            ->wherePivot('status', 'ACTIVE')
            ->wherePivot('role', 'OWNER')
            ->whereKey($id)
            ->firstOrFail();

        return $organization;
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash', 'unique:organizations,slug'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $slug = $data['slug'] ?? Str::slug($data['name']);

        if (Organization::withTrashed()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'slug' => ['The organization slug is already in use.'],
            ]);
        }

        $organization = DB::transaction(function () use ($data, $slug, $request) {
            $organization = Organization::create([...$data, 'slug' => $slug]);
            $permissions = Permission::query()->pluck('id');

            $ownerRole = $organization->roles()->create(['name' => 'OWNER', 'label' => 'Owner', 'is_system' => true]);
            $ownerRole->permissions()->sync($permissions);
            $adminRole = $organization->roles()->create(['name' => 'ADMIN', 'label' => 'Administrator', 'is_system' => true]);
            $adminRole->permissions()->sync($permissions);
            $teacherRole = $organization->roles()->create(['name' => 'TEACHER', 'label' => 'Teacher', 'is_system' => true]);
            $teacherRole->permissions()->sync(Permission::whereIn('name', [
                'course.view', 'course.manage', 'lesson.manage', 'assessment.view', 'assessment.manage',
                'assignment.view', 'assignment.manage', 'attendance.view', 'attendance.manage',
                'announcement.view', 'school_structure.view', 'academic_year.view',
                'teacher_assignment.view', 'student_enrollment.view', 'student_enrollment.manage',
            ])->pluck('id'));
            $organization->roles()->createMany([
                ['name' => 'STUDENT', 'label' => 'Student', 'is_system' => true],
                ['name' => 'PARENT', 'label' => 'Parent', 'is_system' => true],
            ]);
            $organization->members()->attach($request->user()->id, [
                'role_id' => $ownerRole->id, 'role' => 'OWNER', 'status' => 'ACTIVE', 'joined_at' => now(),
            ]);
            return $organization;
        });

        $request->session()->put('active_organization_id', $organization->id);
        return redirect()->route('web.dashboard')->with('success', 'Organization created successfully.');
    }

    public function update(Request $request, int $organization)
    {
        $model = $this->ownedOrganization($request, $organization);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:160', 'alpha_dash', Rule::unique('organizations', 'slug')->ignore($model->id)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        if (Organization::withTrashed()->where('slug', $data['slug'])->where('id', '<>', $model->id)->exists()) {
            throw ValidationException::withMessages(['slug' => ['The organization slug is already in use.']]);
        }

        $model->update($data);
        return back()->with('success', 'Organization updated successfully.');
    }

    public function destroy(Request $request, int $organization)
    {
        $model = $this->ownedOrganization($request, $organization);
        $model->delete();

        if ((int) $request->session()->get('active_organization_id') === (int) $model->id) {
            $request->session()->forget('active_organization_id');
        }

        return redirect()->route('web.organizations.index')->with('success', 'Organization archived successfully.');
    }

    public function switch(Request $request, Organization $organization)
    {
        $membership = $request->user()->organizations()
            ->whereKey($organization->id)
            ->wherePivot('status', 'ACTIVE')
            ->exists();

        abort_unless($membership, 403, 'You are not an active member of this organization.');
        $request->session()->put('active_organization_id', $organization->id);
        return redirect()->route('web.dashboard')->with('success', 'Active organization changed.');
    }
}