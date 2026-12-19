@extends('layouts.app')
@section('title', 'Anak / Siswa Tertaut')
@section('content')
<h4 class="page-title">Anak / Siswa Tertaut</h4>
<div class="card"><div class="card-content"><table class="striped responsive-table"><thead><tr><th>Nama Siswa</th><th>Email</th><th>Hubungan</th><th>Utama</th><th>Aksi</th></tr></thead><tbody>
@forelse($children as $link)
<tr><td>{{ $link->student->name }}</td><td>{{ $link->student->email }}</td><td>{{ $link->relationship }}</td><td>{{ $link->is_primary ? 'Ya' : 'Tidak' }}</td><td><a href="{{ route('web.parent-learning.learning', $link->student_id) }}">Aktivitas belajar</a> · <a href="{{ route('web.parent-learning.attendance', $link->student_id) }}">Kehadiran</a></td></tr>
@empty<tr><td colspan="5">Belum ada siswa yang tertaut.</td></tr>@endforelse
</tbody></table></div></div>
{{ $children->links('vendor.pagination.materialize') }}
@endsection
