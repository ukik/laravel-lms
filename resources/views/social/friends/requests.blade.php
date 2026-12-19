@extends('layouts.app')
@section('title', 'Permintaan Pertemanan')
@section('content')
<h4 class="page-title">Permintaan Pertemanan</h4>
<div class="row">
    <div class="col s12 l6"><div class="card"><div class="card-content"><span class="card-title">Permintaan Masuk</span>
        <ul class="collection">
        @forelse($incoming as $item)
            <li class="collection-item"><strong>{{ $item->requester->name }}</strong><div class="grey-text text-small">{{ $item->created_at->format('d M Y H:i') }}</div>
                <div style="margin-top:10px"><form class="inline-form" method="POST" action="{{ route('web.friends.accept',$item) }}">@csrf @method('PATCH')<button class="btn-small" type="submit">Terima</button></form>
                <form class="inline-form" method="POST" action="{{ route('web.friends.reject',$item) }}">@csrf @method('PATCH')<button class="btn-flat red-text" type="submit">Tolak</button></form></div>
            </li>
        @empty<li class="collection-item grey-text">Tidak ada permintaan masuk.</li>@endforelse
        </ul>{{ $incoming->links('vendor.pagination.materialize') }}
    </div></div></div>
    <div class="col s12 l6"><div class="card"><div class="card-content"><span class="card-title">Permintaan Terkirim</span>
        <ul class="collection">
        @forelse($outgoing as $item)
            <li class="collection-item"><strong>{{ $item->addressee->name }}</strong><div class="grey-text text-small">Menunggu konfirmasi · {{ $item->created_at->format('d M Y H:i') }}</div>
                <form method="POST" action="{{ route('web.friends.cancel',$item) }}" style="margin-top:10px">@csrf @method('DELETE')<button class="btn-flat red-text" type="submit">Batalkan</button></form>
            </li>
        @empty<li class="collection-item grey-text">Tidak ada permintaan terkirim.</li>@endforelse
        </ul>{{ $outgoing->links('vendor.pagination.materialize') }}
    </div></div></div>
</div>
@endsection