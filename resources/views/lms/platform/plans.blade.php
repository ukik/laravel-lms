@extends('layouts.app')
@section('title', 'Pengaturan Paket LMS')
@section('content')
<h4 class="page-title">Pengaturan Paket LMS</h4>
<p class="grey-text">Atur fitur dan kuota setiap paket. Perubahan berlaku pada entitlement aktif sesuai paket, kecuali organisasi memiliki override.</p>

<div class="card"><div class="card-content">
    <span class="card-title">Tambah Paket</span>
    <form method="POST" action="{{ route('web.platform.plans.store') }}">@csrf
        <div class="row">
            <div class="input-field col s12 m4"><input name="name" required maxlength="120"><label>Nama paket</label></div>
            <div class="input-field col s12 m4"><input name="slug" required maxlength="120"><label>Slug</label></div>
            <div class="input-field col s12 m4"><input name="price" type="number" min="0" step="0.01" value="0" required><label class="active">Harga</label></div>
            <div class="input-field col s12 m4"><input name="currency" value="IDR" maxlength="3" required><label class="active">Mata uang</label></div>
            <div class="input-field col s12 m4"><input name="billing_interval_days" type="number" min="0" value="30" required><label class="active">Durasi (hari), 0 untuk permanen</label></div>
            <div class="input-field col s12"><textarea name="description" class="materialize-textarea"></textarea><label>Deskripsi</label></div>
            <div class="input-field col s12 m6"><textarea name="features_json" class="materialize-textarea">{ "assessments": true, "attendance": true, "announcements": true, "video_streaming": false, "certificates": false, "reports": false }</textarea><label class="active">Fitur (JSON)</label></div>
            <div class="input-field col s12 m6"><textarea name="limits_json" class="materialize-textarea">{ "max_members": 50, "max_courses": 5, "max_storage_mb": 1024 }</textarea><label class="active">Kuota (JSON), null = tanpa batas</label></div>
            <div class="col s12"><label><input type="checkbox" name="is_active" value="1" checked><span>Aktif</span></label> &nbsp; <label><input type="checkbox" name="is_permanent" value="1"><span>Permanen (tidak kedaluwarsa)</span></label></div>
            <div class="col s12"><button class="btn">Tambah Paket</button></div>
        </div>
    </form>
</div></div>

@foreach($plans as $plan)
<div class="card"><div class="card-content">
    <span class="card-title">{{ $plan->name }} <small class="grey-text">({{ $plan->slug }})</small></span>
    <form method="POST" action="{{ route('web.platform.plans.update', $plan->id) }}">@csrf @method('PATCH')
        <div class="row">
            <div class="input-field col s12 m4"><input name="name" value="{{ $plan->name }}" required><label class="active">Nama</label></div>
            <div class="input-field col s12 m4"><input name="slug" value="{{ $plan->slug }}" required><label class="active">Slug</label></div>
            <div class="input-field col s12 m4"><input name="price" type="number" min="0" step="0.01" value="{{ $plan->price }}" required><label class="active">Harga</label></div>
            <div class="input-field col s12 m4"><input name="currency" value="{{ $plan->currency }}" maxlength="3" required><label class="active">Mata uang</label></div>
            <div class="input-field col s12 m4"><input name="billing_interval_days" type="number" min="0" value="{{ $plan->billing_interval_days }}" required><label class="active">Durasi (hari)</label></div>
            <div class="input-field col s12"><textarea name="description" class="materialize-textarea">{{ $plan->description }}</textarea><label class="active">Deskripsi</label></div>
            <div class="input-field col s12 m6"><textarea name="features_json" class="materialize-textarea">{{ json_encode($plan->features ?? [], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</textarea><label class="active">Fitur (JSON)</label></div>
            <div class="input-field col s12 m6"><textarea name="limits_json" class="materialize-textarea">{{ json_encode($plan->limits ?? ['max_members' => $plan->max_members, 'max_courses' => $plan->max_courses], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</textarea><label class="active">Kuota (JSON)</label></div>
            <div class="col s12"><label><input type="checkbox" name="is_active" value="1" {{ $plan->is_active ? 'checked' : '' }}><span>Aktif</span></label> &nbsp; <label><input type="checkbox" name="is_permanent" value="1" {{ $plan->is_permanent ? 'checked' : '' }}><span>Permanen</span></label></div>
            <div class="col s12"><button class="btn">Simpan Perubahan</button> <span class="grey-text">Digunakan oleh {{ $plan->subscriptions_count }} langganan</span></div>
        </div>
    </form>
</div></div>
@endforeach

<h5>Override per Organisasi</h5>
<p class="grey-text">Kosongkan kedua JSON untuk menghapus override dan kembali mengikuti paket.</p>
@foreach($subscriptions as $subscription)
<div class="card"><div class="card-content">
    <strong>{{ $subscription->organization?->name ?? 'Organisasi dihapus' }}</strong>
    <span class="grey-text">— {{ $subscription->plan?->name }} · {{ $subscription->status }}</span>
    <form method="POST" action="{{ route('web.platform.plans.override', $subscription->id) }}">@csrf @method('PATCH')
        <div class="row">
            <div class="input-field col s12 m6"><textarea name="limit_overrides_json" class="materialize-textarea">{{ json_encode($subscription->limit_overrides ?? [], JSON_PRETTY_PRINT) }}</textarea><label class="active">Override kuota (JSON)</label></div>
            <div class="input-field col s12 m6"><textarea name="feature_overrides_json" class="materialize-textarea">{{ json_encode($subscription->feature_overrides ?? [], JSON_PRETTY_PRINT) }}</textarea><label class="active">Override fitur (JSON)</label></div>
            <div class="col s12"><button class="btn">Simpan Override</button></div>
        </div>
    </form>
</div></div>
@endforeach
{{ $subscriptions->links() }}
@endsection
