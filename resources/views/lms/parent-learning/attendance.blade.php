@extends('layouts.app')
@section('title', 'Kehadiran Anak')
@section('content')
<h4 class="page-title">Riwayat Kehadiran</h4>
<div class="card"><div class="card-content"><table class="striped responsive-table"><thead><tr><th>Tanggal</th><th>Sesi</th><th>Kelas</th><th>Status</th><th>Catatan</th></tr></thead><tbody>
@forelse($records as $record)
<tr><td>{{ optional($record->session->attendance_date)->format('d M Y') }}</td><td>{{ $record->session->title }}</td><td>{{ $record->session->classroom->name ?? '-' }}</td><td>{{ $record->status }}</td><td>{{ $record->note }}</td></tr>
@empty<tr><td colspan="5">Belum ada catatan kehadiran.</td></tr>@endforelse
</tbody></table></div></div>
{{ $records->links('vendor.pagination.materialize') }}
<a href="{{ route('web.parent-learning.children') }}" class="btn-flat">Kembali</a>
@endsection
