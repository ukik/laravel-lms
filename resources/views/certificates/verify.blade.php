@extends('layouts.app')

@section('title', 'Verifikasi Sertifikat')

@section('content')
<div class="row">
    <div class="col s12 m10 l8 offset-m1 offset-l2">
        <div class="card">
            <div class="card-content center-align">
                @if ($valid)
                    <i class="material-icons large green-text">verified</i>
                    <h4 class="green-text text-darken-2">Sertifikat Valid</h4>
                    <p class="grey-text">Sertifikat ini tercatat dan belum dicabut.</p>
                    <div class="divider" style="margin:24px 0"></div>
                    <p><strong>Nomor Sertifikat</strong><br>{{ $certificate->certificate_number }}</p>
                    <p><strong>Nama Peserta</strong><br>{{ $certificate->student_name }}</p>
                    <p><strong>Kursus</strong><br>{{ $certificate->course_title }}</p>
                    <p><strong>Organisasi</strong><br>{{ $certificate->organization_name }}</p>
                    <p><strong>Tanggal Terbit</strong><br>{{ $certificate->issued_at?->format('d F Y') }}</p>
                @else
                    <i class="material-icons large red-text">gpp_bad</i>
                    <h4 class="red-text text-darken-2">Sertifikat Tidak Valid</h4>
                    <p>Sertifikat tidak ditemukan atau telah dicabut.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
