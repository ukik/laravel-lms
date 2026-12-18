<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\OrganizationSubscription;
use App\Models\Order;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');
        $user = $request->user();

        $isManager = $user->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']);
        $isTeacher = $user->hasOrganizationRole($organization->id, ['TEACHER']);

        $subscription = OrganizationSubscription::where('organization_id', $organization->id)
            ->whereIn('status', ['ACTIVE', 'CANCELLED', 'SUSPENDED', 'EXPIRED'])
            ->with(['plan', 'scheduledPlan'])
            ->latest('id')
            ->first();

        $courses = Course::where('organization_id', $organization->id)
            ->when($isTeacher, fn ($query) => $query->whereHas('teacherAssignment', fn ($assignment) => $assignment
                ->where('teacher_id', $user->id)->where('status', 'ACTIVE')))
            ->count();

        $announcements = Announcement::where('organization_id', $organization->id)
            ->latest('id')->limit(5)->get();

        $orders = Order::where('organization_id', $organization->id)
            ->where('user_id', $user->id)->latest('id')->limit(5)->get();

        return view('dashboard.index', compact(
            'organization',
            'subscription',
            'courses',
            'announcements',
            'orders',
            'isManager'
        ));
    }
}
