<?php

namespace App\Modules\Social\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Social\Models\Friendship;
use App\Models\User;
use App\Modules\Social\Models\UserSocialSetting;
use App\Modules\Core\Notifications\LearningActivityNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FriendController extends Controller
{
    public function people(Request $request)
    {
        $user = $request->user();
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $query = trim((string) ($filters['q'] ?? ''));

        $people = User::query()
            ->select(['id', 'name', 'created_at'])
            ->where('id', '<>', $user->id)
            ->whereNotIn('id', UserSocialSetting::query()->select('user_id')->where('is_discoverable', false))
            ->whereNotIn('id', DB::table('user_blocks')->select('blocked_id')->where('blocker_id', $user->id))
            ->whereNotIn('id', DB::table('user_blocks')->select('blocker_id')->where('blocked_id', $user->id))
            ->when($query !== '', fn ($users) => $users->where('name', 'like', '%' . addcslashes($query, '%_') . '%'))
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        $ids = $people->getCollection()->pluck('id');
        $settings = UserSocialSetting::whereIn('user_id', $ids)->get()->keyBy('user_id');
        $people->getCollection()->each(fn ($person) => $person->setAttribute('allow_friend_requests', $settings[$person->id]->allow_friend_requests ?? true));
        $relations = Friendship::where(fn ($q) => $q->where('requester_id', $user->id)->whereIn('addressee_id', $ids))
            ->orWhere(fn ($q) => $q->where('addressee_id', $user->id)->whereIn('requester_id', $ids))
            ->get();

        $friendStatuses = [];
        foreach ($relations as $relation) {
            $friendStatuses[(int) $relation->requester_id === (int) $user->id ? $relation->addressee_id : $relation->requester_id] = [
                'status' => $relation->status,
                'outgoing' => (int) $relation->requester_id === (int) $user->id,
            ];
        }

        return view('social.friends.people', compact('people', 'query', 'friendStatuses'));
    }

    public function friends(Request $request)
    {
        $userId = $request->user()->id;
        $friends = Friendship::with(['requester:id,name', 'addressee:id,name'])
            ->where('status', 'ACCEPTED')
            ->where(fn ($query) => $query->where('requester_id', $userId)->orWhere('addressee_id', $userId))
            ->latest('responded_at')->paginate(20);

        return view('social.friends.index', compact('friends'));
    }

    public function requests(Request $request)
    {
        $userId = $request->user()->id;
        $incoming = Friendship::with('requester:id,name')
            ->where('addressee_id', $userId)->where('status', 'PENDING')->latest()->paginate(15, ['*'], 'incoming_page');
        $outgoing = Friendship::with('addressee:id,name')
            ->where('requester_id', $userId)->where('status', 'PENDING')->latest()->paginate(15, ['*'], 'outgoing_page');

        return view('social.friends.requests', compact('incoming', 'outgoing'));
    }

    public function profile(Request $request, int $user)
    {
        $profile = User::query()->select(['id', 'name', 'created_at'])->findOrFail($user);
        $socialSettings = UserSocialSetting::where('user_id', $profile->id)->first();
        abort_if((int) $profile->id === (int) $request->user()->id, 404);
        abort_if($this->isBlocked($request->user()->id, $profile->id), 404);

        $isFriend = Friendship::where('status', 'ACCEPTED')
            ->where(fn ($query) => $query->where(fn ($q) => $q->where('requester_id', $profile->id)->where('addressee_id', $request->user()->id))
                ->orWhere(fn ($q) => $q->where('requester_id', $request->user()->id)->where('addressee_id', $profile->id)))
            ->exists();

        abort_unless($isFriend || ($socialSettings?->is_discoverable ?? true), 404);

        $relation = Friendship::where(fn ($query) => $query->where('requester_id', $request->user()->id)->where('addressee_id', $profile->id))
            ->orWhere(fn ($query) => $query->where('requester_id', $profile->id)->where('addressee_id', $request->user()->id))
            ->first();

        $canRequest = $socialSettings?->allow_friend_requests ?? true;

        $friendCount = Friendship::where('status', 'ACCEPTED')
            ->where(fn ($query) => $query->where('requester_id', $profile->id)->orWhere('addressee_id', $profile->id))
            ->count();

        return view('social.friends.profile', compact('profile', 'relation', 'isFriend', 'friendCount', 'canRequest'));
    }

    public function send(Request $request, int $user)
    {
        $sender = $request->user();
        $target = User::findOrFail($user);
        abort_if((int) $sender->id === (int) $target->id, 422);

        DB::transaction(function () use ($sender, $target): void {
            $this->lockUserPair($sender->id, $target->id);
            abort_if($this->isBlocked($sender->id, $target->id), 404);

            $pairKey = min($sender->id, $target->id) . ':' . max($sender->id, $target->id);
            $friendship = Friendship::where('pair_key', $pairKey)->lockForUpdate()->first();

            if ($friendship?->status === 'ACCEPTED') {
                return;
            }

            if ($friendship?->status === 'PENDING' && (int) $friendship->requester_id === (int) $target->id) {
                $friendship->update(['status' => 'ACCEPTED', 'responded_at' => now()]);
                $target->notify(new LearningActivityNotification(null, 'friend_accepted', 'Permintaan pertemanan diterima', $sender->name . ' menerima permintaan pertemanan Anda.', '/friends', ['user_id' => $sender->id]));
                return;
            }

            if ($friendship?->status === 'PENDING') {
                return;
            }

            $settings = UserSocialSetting::firstOrCreate(['user_id' => $target->id]);
            abort_unless($settings->allow_friend_requests && $settings->is_discoverable, 403, 'Pengguna tidak menerima permintaan pertemanan.');

            if (! $friendship) {
                $friendship = new Friendship(['pair_key' => $pairKey]);
            }

            $friendship->fill([
                'requester_id' => $sender->id,
                'addressee_id' => $target->id,
                'status' => 'PENDING',
                'responded_at' => null,
            ]);
            $friendship->save();

            $target->notify(new LearningActivityNotification(null, 'friend_request', 'Permintaan pertemanan', $sender->name . ' mengirim permintaan pertemanan.', '/friends/requests', ['user_id' => $sender->id]));
        });

        return back()->with('success', 'Permintaan pertemanan berhasil diproses.');
    }
    public function accept(Request $request, Friendship $friendship)
    {
        DB::transaction(function () use ($request, $friendship): void {
            $this->lockUserPair($friendship->requester_id, $friendship->addressee_id);
            $locked = Friendship::whereKey($friendship->id)->lockForUpdate()->firstOrFail();

            abort_unless((int) $locked->addressee_id === (int) $request->user()->id && $locked->status === 'PENDING', 404);
            abort_if($this->isBlocked($locked->requester_id, $locked->addressee_id), 404);

            $locked->update(['status' => 'ACCEPTED', 'responded_at' => now()]);
            $locked->requester->notify(new LearningActivityNotification(null, 'friend_accepted', 'Permintaan pertemanan diterima', $request->user()->name . ' menerima permintaan pertemanan Anda.', '/friends', ['user_id' => $request->user()->id]));
        });

        return back()->with('success', 'Permintaan pertemanan diterima.');
    }
    public function reject(Request $request, Friendship $friendship)
    {
        DB::transaction(function () use ($request, $friendship): void {
            $this->lockUserPair($friendship->requester_id, $friendship->addressee_id);
            $locked = Friendship::whereKey($friendship->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $locked->addressee_id === (int) $request->user()->id && $locked->status === 'PENDING', 404);
            $locked->update(['status' => 'REJECTED', 'responded_at' => now()]);
        });

        return back()->with('success', 'Permintaan pertemanan ditolak.');
    }
    public function cancel(Request $request, Friendship $friendship)
    {
        DB::transaction(function () use ($request, $friendship): void {
            $this->lockUserPair($friendship->requester_id, $friendship->addressee_id);
            $locked = Friendship::whereKey($friendship->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $locked->requester_id === (int) $request->user()->id && $locked->status === 'PENDING', 404);
            $locked->update(['status' => 'CANCELLED', 'responded_at' => now()]);
        });

        return back()->with('success', 'Permintaan pertemanan dibatalkan.');
    }
    public function unfriend(Request $request, int $user)
    {
        abort_if((int) $request->user()->id === (int) $user, 404);
        User::findOrFail($user);

        DB::transaction(function () use ($request, $user): void {
            $this->lockUserPair($request->user()->id, $user);
            Friendship::where('status', 'ACCEPTED')
                ->where(fn ($query) => $query->where(fn ($q) => $q->where('requester_id', $request->user()->id)->where('addressee_id', $user))
                    ->orWhere(fn ($q) => $q->where('requester_id', $user)->where('addressee_id', $request->user()->id)))
                ->delete();
        });

        return back()->with('success', 'Pertemanan berhasil dihapus.');
    }
    public function block(Request $request, int $user)
    {
        abort_if((int) $request->user()->id === (int) $user, 404);
        User::findOrFail($user);

        DB::transaction(function () use ($request, $user): void {
            $this->lockUserPair($request->user()->id, $user);
            DB::table('user_blocks')->updateOrInsert(
                ['blocker_id' => $request->user()->id, 'blocked_id' => $user],
                ['created_at' => now(), 'updated_at' => now()]
            );
            Friendship::where(fn ($query) => $query->where('requester_id', $request->user()->id)->where('addressee_id', $user))
                ->orWhere(fn ($query) => $query->where('requester_id', $user)->where('addressee_id', $request->user()->id))
                ->delete();
        });

        return redirect()->route('web.friends.settings')->with('success', 'Pengguna berhasil diblokir.');
    }
    public function unblock(Request $request, int $user)
    {
        abort_if((int) $request->user()->id === (int) $user, 404);
        User::findOrFail($user);

        DB::transaction(function () use ($request, $user): void {
            $this->lockUserPair($request->user()->id, $user);
            DB::table('user_blocks')->where('blocker_id', $request->user()->id)->where('blocked_id', $user)->delete();
        });

        return back()->with('success', 'Blokir berhasil dibatalkan.');
    }

    public function settings(Request $request)
    {
        $settings = DB::transaction(function () use ($request) {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            return UserSocialSetting::firstOrCreate(['user_id' => $request->user()->id]);
        });
        $blockedUsers = User::join('user_blocks', 'users.id', '=', 'user_blocks.blocked_id')
            ->where('user_blocks.blocker_id', $request->user()->id)
            ->select('users.id', 'users.name')->orderBy('users.name')->get();

        return view('social.friends.settings', compact('settings', 'blockedUsers'));
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'is_discoverable' => ['nullable', 'boolean'],
            'allow_friend_requests' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($request): void {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            UserSocialSetting::updateOrCreate(
                ['user_id' => $request->user()->id],
                [
                    'is_discoverable' => $request->boolean('is_discoverable'),
                    'allow_friend_requests' => $request->boolean('allow_friend_requests'),
                ]
            );
        });

        return back()->with('success', 'Pengaturan privasi berhasil disimpan.');
    }

    private function lockUserPair(int $firstUserId, int $secondUserId): void
    {
        $users = User::query()
            ->whereIn('id', [$firstUserId, $secondUserId])
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);

        abort_unless($users->count() === 2, 404);
    }

    private function isBlocked(int $firstUserId, int $secondUserId): bool
    {
        return DB::table('user_blocks')
            ->where(fn ($query) => $query->where('blocker_id', $firstUserId)->where('blocked_id', $secondUserId))
            ->orWhere(fn ($query) => $query->where('blocker_id', $secondUserId)->where('blocked_id', $firstUserId))
            ->exists();
    }
}
