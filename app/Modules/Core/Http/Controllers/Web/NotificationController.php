<?php

namespace App\Modules\Core\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $organizationId = $this->activeOrganizationId($request);
        $notifications = $request->user()->notifications()
            ->when(
                $organizationId,
                fn ($query) => $query->where(fn ($items) => $items->where('data->organization_id', $organizationId)->orWhereNull('data->organization_id')),
                fn ($query) => $query->whereNull('data->organization_id')
            )
            ->latest()->paginate(20);

        return view('core.notifications.index', compact('notifications'));
    }

    public function read(Request $request, string $notification)
    {
        $organizationId = $this->activeOrganizationId($request);
        $item = $request->user()->notifications()
            ->when(
                $organizationId,
                fn ($query) => $query->where(fn ($items) => $items->where('data->organization_id', $organizationId)->orWhereNull('data->organization_id')),
                fn ($query) => $query->whereNull('data->organization_id')
            )
            ->findOrFail($notification);
        $item->markAsRead();

        $url = $item->data['url'] ?? route('web.notifications.index');
        // Notification destinations must remain on this application.
        if (! is_string($url) || ! str_starts_with($url, '/') || str_starts_with($url, '//') || str_contains($url, '\\') || parse_url($url, PHP_URL_SCHEME) || parse_url($url, PHP_URL_HOST)) {
            $url = route('web.notifications.index');
        }

        return redirect()->to($url);
    }

    public function readAll(Request $request)
    {
        $organizationId = $this->activeOrganizationId($request);
        $request->user()->unreadNotifications()
            ->when(
                $organizationId,
                fn ($query) => $query->where(fn ($items) => $items->where('data->organization_id', $organizationId)->orWhereNull('data->organization_id')),
                fn ($query) => $query->whereNull('data->organization_id')
            )
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }
    private function activeOrganizationId(Request $request): ?int
    {
        $organization = $request->attributes->get('activeOrganization');

        if ($organization) {
            return (int) $organization->id;
        }

        $organizationId = $request->session()->get('active_organization_id');

        if (! $organizationId) {
            return null;
        }

        $organization = $request->user()->organizations()
            ->where('organizations.status', 'ACTIVE')
            ->wherePivot('status', 'ACTIVE')
            ->whereKey($organizationId)
            ->first();

        return $organization ? (int) $organization->id : null;
    }

}
