<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $notifications = $request->user()->notifications()
            ->where('data->organization_id', $organization->id)->latest()->paginate(20);

        return response()->json(['success' => true, 'data' => [
            'unread_count' => $request->user()->unreadNotifications()->where('data->organization_id', $organization->id)->count(),
            'notifications' => $notifications,
        ]]);
    }

    public function read(Request $request, string $notificationId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $notification = $request->user()->notifications()
            ->where('data->organization_id', $organization->id)->findOrFail($notificationId);
        $notification->markAsRead();

        return response()->json(['success' => true, 'message' => 'Notification marked as read.']);
    }

    public function readAll(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $count = $request->user()->unreadNotifications()
            ->where('data->organization_id', $organization->id)->update(['read_at' => now()]);

        return response()->json(['success' => true, 'data' => ['updated' => $count]]);
    }
}
