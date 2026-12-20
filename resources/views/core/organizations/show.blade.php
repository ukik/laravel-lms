@extends('layouts.app')
@section('title', 'Detail Organisasi')
@section('content')
<div class="row valign-wrapper">
    <div class="col s12 m8"><h4 class="page-title">{{ $model->name }}</h4><p class="grey-text">Detail organisasi, lokasi operasional, dan keanggotaan.</p></div>
    <div class="col s12 m4 right-align"><a href="{{ route('web.organizations.index') }}" class="btn-flat">Kembali</a></div>
</div>
<div class="row">
    <div class="col s12 m6"><div class="card"><div class="card-content">
        <span class="card-title">Informasi Organisasi</span>
        <p><strong>Nama</strong><br>{{ $model->name }}</p>
        <p><strong>Jenis</strong><br>{{ $model->organization_type ?: '-' }}</p>
        <p><strong>Slug</strong><br>{{ $model->slug }}</p>
        <p><strong>Email</strong><br>{{ $model->email ?: '-' }}</p>
        <p><strong>Telepon</strong><br>{{ $model->phone ?: '-' }}</p>
    </div></div></div>
    <div class="col s12 m6"><div class="card"><div class="card-content">
        <span class="card-title">Keanggotaan Organisasi</span>
        <h3>{{ number_format($model->members_count) }}</h3>
        <p class="grey-text">Anggota aktif organisasi</p>
        <p><strong>Peran Anda:</strong> {{ $model->pivot->role }}</p>
        <p><strong>Status:</strong> {{ $model->pivot->status }}</p>
        <form method="POST" action="{{ route('web.organizations.switch', $model->id) }}">@csrf<button class="btn">Jadikan Organisasi Aktif</button></form>
    </div></div></div>
</div>

<div class="card"><div class="card-content">
    <span class="card-title">Lokasi Operasional</span>
    <p class="grey-text">Setiap lokasi merupakan unit operasional tersendiri. Nantinya setiap lokasi akan memiliki lisensi platform masing-masing.</p>
    @forelse($model->locations as $location)
        <div class="card-panel">
            <div class="row">
                <div class="col s12 m8">
                    <strong>{{ $location->name }}</strong>
                    @if($location->is_primary)<span class="new badge blue" data-badge-caption="Utama"></span>@endif
                    <p class="grey-text">{{ $location->code ?: '-' }} · {{ $location->slug }} · {{ $location->status }}</p>
                    <p>{{ $location->address ?: 'Alamat belum diisi' }}</p>
                    <p><strong>Anggota lokasi:</strong>
                        {{ $location->members->where('pivot.status', 'ACTIVE')->count() }}
                    </p>
                    @foreach($location->members->where('pivot.status', 'ACTIVE') as $member)
                        <span class="chip">{{ $member->name }} ({{ $member->email }})</span>
                        @if($model->pivot->role === 'OWNER')
                            <form method="POST" action="{{ route('web.locations.members.remove', [$model->id, $location->id, $member->id]) }}" class="inline-form">
                                @csrf @method('DELETE')
                                <button class="btn-small red">Cabut Akses</button>
                            </form>
                        @endif
                    @endforeach
                </div>
                @if($model->pivot->role === 'OWNER')
                <div class="col s12 m4">
                    <form method="POST" action="{{ route('web.locations.update', [$model->id, $location->id]) }}">
                        @csrf @method('PATCH')
                        <div class="input-field"><input name="name" value="{{ $location->name }}" required maxlength="150"><label class="active">Nama Lokasi</label></div>
                        <div class="input-field"><input name="code" value="{{ $location->code }}"><label class="active">Kode</label></div>
                        <div class="input-field"><input name="address" value="{{ $location->address }}"><label class="active">Alamat</label></div>
                        @if(!$location->is_primary)
                            <div class="input-field"><select name="status"><option value="ACTIVE" @selected($location->status === 'ACTIVE')>Aktif</option><option value="INACTIVE" @selected($location->status === 'INACTIVE')>Nonaktif</option></select><label>Status</label></div>
                        @endif
                        <button class="btn-small">Simpan Lokasi</button>
                    </form>
                    @if($location->status === 'ACTIVE' && $members->isNotEmpty())
                    <form method="POST" action="{{ route('web.locations.members.assign', [$model->id, $location->id]) }}" class="q-mt-md">
                        @csrf
                        <div class="input-field"><select name="user_id" required><option value="" disabled selected>Pilih anggota organisasi</option>
                            @foreach($members as $member)
                                @if(!$member->hasOrganizationRole($model->id, ['OWNER']))
                                    <option value="{{ $member->id }}">{{ $member->name }} — {{ $member->email }}</option>
                                @endif
                            @endforeach
                        </select><label>Berikan akses lokasi</label></div>
                        <button class="btn-small blue">Tambahkan Anggota</button>
                    </form>
                    @endif
                </div>
                @endif
            </div>
        </div>
    @empty
        <p class="grey-text">Belum ada lokasi yang dapat ditampilkan untuk akun ini.</p>
    @endforelse

    @if($model->pivot->role === 'OWNER')
    <div class="divider"></div>
    <h5>Tambah Lokasi</h5>
    <form method="POST" action="{{ route('web.locations.store', $model->id) }}">
        @csrf
        <div class="row">
            <div class="input-field col s12 m6"><input name="name" required maxlength="150"><label>Nama Lokasi</label></div>
            <div class="input-field col s12 m6"><input name="code" maxlength="40"><label>Kode Lokasi (opsional)</label></div>
            <div class="input-field col s12"><input name="address" maxlength="2000"><label>Alamat (opsional)</label></div>
        </div>
        <button class="btn">Tambah Lokasi</button>
    </form>
    @endif
</div></div>
@endsection
