@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="row dashboard-hero">
    <div class="col s12 m8">
        <span class="dashboard-eyebrow">DASHBOARD {{ $isPlatform ? 'PLATFORM' : ($role === 'OWNER' || $role === 'ADMIN' ? 'ORGANISASI' : $role) }}</span>
        <h4 class="page-title">Halo, {{ auth()->user()->name }}</h4>\n        <p class="dashboard-welcome">Selamat datang kembali. Berikut ringkasan aktivitas di {{ $organization->name }}.</p>
        <p class="grey-text">{{ $organization->slug }}</p>
    </div>
    <div class="col s12 m4 right-align">
        <a href="{{ route('web.organizations.index') }}" class="btn-flat dashboard-switch"><i class="material-icons left">swap_horiz</i>Ganti Organisasi</a>
    </div>
</div>

@if($isPlatform)
    <div class="row">
        <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Organisasi Aktif</span><h5>{{ $organization->name }}</h5><a href="{{ route('web.organizations.index') }}">Kelola organisasi</a></div></div></div>
        <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Kursus pada Organisasi Aktif</span><h3>{{ $courses }}</h3><a href="{{ route('web.courses.index') }}">Lihat kursus</a></div></div></div>
        <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Status Langganan</span><h5>{{ $subscription?->effective_status ?? 'NONE' }}</h5><p>{{ $subscription?->plan?->name ?? 'Belum ada paket aktif' }}</p><a href="{{ route('web.billing.platform.queue') }}">Verifikasi pembayaran</a></div></div></div>
    </div>
    <div class="card"><div class="card-content"><span class="card-title">Administrasi Platform</span><p>Kelola verifikasi pembayaran manual dan rekonsiliasi/refund dari menu platform.</p><a href="{{ route('web.billing.platform.queue') }}" class="btn">Verifikasi langganan</a> <a href="{{ route('web.billing.platform.reconciliation') }}" class="btn-flat">Rekonsiliasi & Refund</a></div></div>
@elseif($isManager)
    <div class="row">
        <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Kursus</span><h3>{{ $courses }}</h3><a href="{{ route('web.courses.index') }}">Kelola kursus</a></div></div></div>
        <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Siswa Aktif</span><h3>{{ $dashboardStats['students'] ?? 0 }}</h3><a href="{{ route('web.school-roster.student-enrollments.index') }}">Lihat roster</a></div></div></div>
        <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Guru Aktif</span><h3>{{ $dashboardStats['teachers'] ?? 0 }}</h3><a href="{{ route('web.school-roster.teacher-assignments.index') }}">Penugasan guru</a></div></div></div>
    </div>
    <div class="row">
        <div class="col s12 m6"><div class="card"><div class="card-content"><span class="card-title">Langganan Organisasi</span><h5>{{ $subscription?->effective_status ?? 'NONE' }}</h5><p>{{ $subscription?->plan?->name ?? 'Belum ada paket aktif' }}</p><a href="{{ route('web.billing.index') }}">Kelola tagihan</a></div></div></div>
        <div class="col s12 m6"><div class="card"><div class="card-content"><span class="card-title">Pendaftaran Aktif</span><h3>{{ $dashboardStats['active_enrollments'] ?? 0 }}</h3><p class="grey-text">Total pendaftaran siswa aktif pada organisasi ini.</p></div></div></div>
    </div>
@elseif($isTeacher)
    <div class="row">
        <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Kursus yang Diajar</span><h3>{{ $courses }}</h3><a href="{{ route('web.courses.index') }}">Buka kursus</a></div></div></div>
        <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Kelas Aktif</span><h3>{{ $dashboardStats['classes'] ?? 0 }}</h3><a href="{{ route('web.attendance.index') }}">Kelola kehadiran</a></div></div></div>
        <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Tugas Perlu Dinilai</span><h3>{{ $dashboardStats['assignments_to_review'] ?? 0 }}</h3><a href="{{ route('web.courses.index') }}">Buka kursus</a></div></div></div>
    </div>
    <div class="card"><div class="card-content"><span class="card-title">Aksi Pengajar</span><p>Kelola materi kursus, pantau kehadiran, tinjau pengumpulan tugas, dan sampaikan pengumuman kepada siswa.</p><a href="{{ route('web.announcements.mine') }}" class="btn-flat">Kotak masuk pengumuman</a></div></div>
@elseif($role === 'STUDENT')
    <div class="row">
        <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Kursus Saya</span><h3>{{ $dashboardStats['enrolled_courses'] ?? 0 }}</h3><a href="{{ route('web.student-learning.courses') }}">Lanjut belajar</a></div></div></div>
        <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Tugas Belum Dikumpulkan</span><h3>{{ $dashboardStats['open_assignments'] ?? 0 }}</h3><a href="{{ route('web.assignments.available') }}">Lihat tugas</a></div></div></div>
        <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Riwayat Percobaan Asesmen</span><h3>{{ $dashboardStats['assessment_attempts'] ?? 0 }}</h3><a href="{{ route('web.assessments.available') }}">Buka asesmen</a></div></div></div>
    </div>
    <div class="card"><div class="card-content"><span class="card-title">Mulai Belajar</span><p>Temukan kursus, lanjutkan materi, kerjakan tugas, dan pantau hasil belajar Anda.</p><a href="{{ route('web.student-learning.catalog') }}" class="btn">Jelajahi katalog kursus</a></div></div>
@elseif($role === 'PARENT')
    <div class="row">
        <div class="col s12 m6"><div class="card"><div class="card-content"><span class="grey-text">Anak / Siswa Tertaut</span><h3>{{ $dashboardStats['children'] ?? 0 }}</h3><a href="{{ route('web.parent-learning.children') }}">Lihat anak tertaut</a></div></div></div>
        <div class="col s12 m6"><div class="card"><div class="card-content"><span class="grey-text">Kursus Anak</span><h3>{{ $dashboardStats['children_courses'] ?? 0 }}</h3><a href="{{ route('web.parent-learning.children') }}">Pantau pembelajaran</a></div></div></div>
    </div>
    <div class="card"><div class="card-content"><span class="card-title">Pemantauan Anak</span><p>Pantau perkembangan kursus, kehadiran, asesmen, dan pengumpulan tugas anak yang terhubung dengan akun Anda.</p><a href="{{ route('web.parent-learning.children') }}" class="btn">Buka ringkasan anak</a></div></div>
@else
    <div class="card"><div class="card-content"><span class="card-title">Ringkasan Organisasi</span><h3>{{ $courses }} Kursus</h3><p>Peran aktif: {{ $role ?: 'Tidak diketahui' }}</p></div></div>
@endif

@if($isManager || $isTeacher)
<div class="card dashboard-chart-card">
    <div class="card-content">
        <div class="row" style="margin-bottom:12px">
            <div class="col s8"><span class="card-title">Aktivitas Pendaftaran</span><p class="grey-text text-small">Data pendaftaran siswa dalam 7 hari terakhir</p></div>
            <div class="col s4 right-align"><span class="dashboard-chart-total">{{ $enrollmentTrend->sum('total') }}</span><div class="grey-text text-small">Pendaftaran</div></div>
        </div>
        <div class="dashboard-chart" role="img" aria-label="Grafik pendaftaran siswa selama tujuh hari terakhir">
            @foreach($enrollmentTrend as $point)
                <div class="dashboard-chart-column">
                    <span class="dashboard-chart-value">{{ $point['total'] }}</span>
                    <div class="dashboard-chart-track"><span style="height: {{ $point['total'] ? max(5, ($point['total'] / $maxEnrollmentTrend) * 100) : 2 }}%"></span></div>
                    <span class="dashboard-chart-label">{{ $point['label'] }}</span>
                    <span class="dashboard-chart-date">{{ $point['date'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

<div class="row">
    <div class="col s12 l7"><div class="card"><div class="card-content"><span class="card-title">Pengumuman Terbaru</span>
        @forelse($announcements as $announcement)
            <div class="divider"></div><p><strong>{{ $announcement->title }}</strong><br><span class="grey-text text-small">{{ $announcement->created_at?->format('d M Y H:i') }}</span></p>
        @empty<p class="grey-text">Belum ada pengumuman.</p>@endforelse
        @if(in_array($role, ['STUDENT', 'PARENT', 'TEACHER'], true))
            <a href="{{ route('web.announcements.mine') }}" class="btn-flat">Lihat kotak masuk</a>
        @endif
    </div></div></div>
    <div class="col s12 l5"><div class="card"><div class="card-content"><span class="card-title">Pesanan Terbaru</span>
        @forelse($orders as $order)
            <div class="divider"></div><div class="row" style="margin:10px 0"><div class="col s8"><strong>{{ $order->order_number }}</strong><br><span class="grey-text text-small">{{ $order->created_at?->format('d M Y H:i') }}</span></div><div class="col s4 right-align">{{ $order->effective_status }}</div></div>
        @empty<p class="grey-text">Belum ada pesanan.</p>@endforelse
        <a href="{{ route('web.billing.index') }}" class="btn-flat">Lihat tagihan</a>
    </div></div></div>
</div>
@endsection
