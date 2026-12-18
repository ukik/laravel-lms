@extends('layouts.app')
@section('title', 'Sertifikat Saya')
@section('content')
<h4 class="page-title">Sertifikat Saya</h4>
<div class="card"><div class="card-content">
<table class="striped responsive-table"><thead><tr><th>Nomor Sertifikat</th><th>Kursus</th><th>Tanggal Terbit</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($certificates as $certificate)
<tr><td>{{ $certificate->certificate_number }}</td><td>{{ $certificate->course_title }}</td><td>{{ $certificate->issued_at?->format('d M Y') }}</td><td>{{ $certificate->revoked_at ? 'Dicabut' : 'Valid' }}</td><td>@if(!$certificate->revoked_at)<a href="{{ route('web.certificates.download', $certificate->id) }}">Unduh PDF</a> · <a target="_blank" href="{{ route('certificates.verify', $certificate->verification_code) }}">Verifikasi</a>@endif</td></tr>
@empty<tr><td colspan="5">Belum ada sertifikat.</td></tr>@endforelse
</tbody></table>
</div></div>
{{ $certificates->links('vendor.pagination.materialize') }}
@endsection
