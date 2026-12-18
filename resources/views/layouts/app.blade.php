<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'LMS') · {{ config('app.name', 'LMS') }}</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css" rel="stylesheet">
    <style>
        body { background:#f5f7fa; color:#263238; }
        nav { background:#263b53; }
        nav .brand-logo { font-size:1.35rem; }
        .page-title { margin-top:0; font-size:2rem; font-weight:500; }
        .container-main { width:92%; max-width:1440px; margin:0 auto; padding:28px 0 48px; }
        .card { border-radius:10px; }
        .card .card-content { padding:22px; }
        .btn, .btn-small { background:#1976d2; border-radius:6px; text-transform:none; }
        .btn:hover, .btn-small:hover { background:#1565c0; }
        .btn-flat { text-transform:none; }
        .inline-form { display:inline-block; }
        .term-row { margin:10px 0 0; padding:8px 0; border-bottom:1px solid #eee; }
        .text-small { font-size:.85rem; }
        .pagination li.active { background:#1976d2; }
        .flash { margin-bottom:18px; border-radius:6px; padding:14px 18px; }
        .flash-success { background:#e8f5e9; color:#2e7d32; }
        .flash-warning { background:#fff8e1; color:#8d6e00; }
        .flash-error { background:#ffebee; color:#c62828; }
        .modal { max-height:88%; border-radius:10px; }
        @media (max-width:600px) { .page-title { font-size:1.65rem; } nav .brand-logo { font-size:1.1rem; } }
    </style>
    @stack('styles')
</head>
<body>
    @auth
    <nav>
        <div class="nav-wrapper container">
            <a href="{{ route('web.dashboard') }}" class="brand-logo">{{ config('app.name', 'LMS') }}</a>
            <a href="#" data-target="mobile-menu" class="sidenav-trigger"><i class="material-icons">menu</i></a>
            <ul class="right hide-on-med-and-down">
                <li><a href="{{ route('web.dashboard') }}">Dashboard</a></li>
                <li><a href="{{ route('web.organizations.index') }}">Organisasi</a></li>
                <li><a href="{{ route('web.courses.index') }}">Kursus</a></li>
                <li><a href="{{ route('web.academic-years.index') }}">Tahun Ajaran</a></li>
                <li><a class="dropdown-trigger" href="#!" data-target="structure-menu">Struktur Sekolah <i class="material-icons right">arrow_drop_down</i></a></li>
                <li><a class="dropdown-trigger" href="#!" data-target="roster-menu">Roster <i class="material-icons right">arrow_drop_down</i></a></li>
                <li><a class="dropdown-trigger" href="#!" data-target="access-menu">Akses <i class="material-icons right">arrow_drop_down</i></a></li>
                <li><a class="dropdown-trigger" href="#!" data-target="learning-menu">Pembelajaran <i class="material-icons right">arrow_drop_down</i></a></li>
                <li><a class="dropdown-trigger" href="#!" data-target="reports-menu">Laporan <i class="material-icons right">arrow_drop_down</i></a></li>
                <li><a href="{{ route('web.certificates.index') }}">Sertifikat saya</a></li>
        <li><a href="{{ route('web.billing.index') }}">Tagihan</a></li>
        @if(auth()->user()->is_superadmin)
<li><a href="{{ route('web.billing.platform.queue') }}">Verifikasi Langganan</a></li>
<li><a href="{{ route('web.billing.platform.reconciliation') }}">Rekonsiliasi & Refund</a></li>
@endif
                <li><a href="#!" class="dropdown-trigger" data-target="account-menu">{{ auth()->user()->name }} <i class="material-icons right">arrow_drop_down</i></a></li>
            </ul>
        </div>
    </nav>
    <ul id="mobile-menu" class="sidenav">
        <li><a href="{{ route('web.dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('web.organizations.index') }}">Organisasi</a></li>
        <li><a href="{{ route('web.courses.index') }}">Kursus</a></li>
        <li><a href="{{ route('web.academic-years.index') }}">Tahun Ajaran</a></li>
        <li><a href="{{ route('web.school-structure.index', 'departments') }}">Departemen</a></li>
        <li><a href="{{ route('web.school-structure.index', 'grade-levels') }}">Tingkat Kelas</a></li>
        <li><a href="{{ route('web.school-structure.index', 'classrooms') }}">Ruang Kelas</a></li>
        <li><a href="{{ route('web.school-structure.index', 'subjects') }}">Mata Pelajaran</a></li>
        <li><a href="{{ route('web.access.members') }}">Anggota</a></li>
        <li><a href="{{ route('web.access.roles') }}">Role & Hak Akses</a></li>
        <li><a href="{{ route('web.school-roster.teacher-assignments.index') }}">Penugasan Guru</a></li>
        <li><a href="{{ route('web.school-roster.student-enrollments.index') }}">Pendaftaran Siswa</a></li>
        <li><a href="{{ route('web.school-roster.student-guardians.index') }}">Orang Tua / Wali</a></li>
        <li><a href="{{ route('web.billing.index') }}">Tagihan</a></li>
        @if(auth()->user()->is_superadmin)
            <li><a href="{{ route('web.billing.platform.queue') }}">Verifikasi Langganan</a></li>
            <li><a href="{{ route('web.billing.platform.reconciliation') }}">Rekonsiliasi & Refund</a></li>
        @endif
        <li><a href="{{ route('web.student-learning.catalog') }}">Katalog Kursus</a></li>
        <li><a href="{{ route('web.student-learning.courses') }}">Kursus Saya</a></li>
        <li><a href="{{ route('web.parent-learning.children') }}">Anak / Siswa Tertaut</a></li>
        <li><a href="{{ route('web.attendance.mine') }}">Kehadiran Saya</a></li>
        <li><a href="{{ route('web.announcements.mine') }}">Pengumuman Saya</a></li>
        <li><a href="{{ route('web.assessments.available') }}">Asesmen</a></li>
        <li><a href="{{ route('web.assignments.available') }}">Tugas</a></li>
        <li><a href="{{ route('web.certificates.index') }}">Sertifikat Saya</a></li>
        <li><div class="divider"></div></li>
        <li>
            <form method="POST" action="{{ route('web.logout') }}" class="center-align">@csrf
                <button class="btn red">Logout</button>
            </form>
        </li>
    </ul>
    <ul id="structure-menu" class="dropdown-content">
        <li><a href="{{ route('web.school-structure.index', 'departments') }}">Departemen</a></li>
        <li><a href="{{ route('web.school-structure.index', 'grade-levels') }}">Tingkat Kelas</a></li>
        <li><a href="{{ route('web.school-structure.index', 'classrooms') }}">Ruang Kelas</a></li>
        <li><a href="{{ route('web.school-structure.index', 'subjects') }}">Mata Pelajaran</a></li>
    </ul>
    <ul id="roster-menu" class="dropdown-content">
        <li><a href="{{ route('web.school-roster.teacher-assignments.index') }}">Penugasan Guru</a></li>
        <li><a href="{{ route('web.school-roster.student-enrollments.index') }}">Pendaftaran Siswa</a></li>
        <li><a href="{{ route('web.school-roster.student-guardians.index') }}">Orang Tua / Wali</a></li>
    </ul>
    <ul id="access-menu" class="dropdown-content">
        <li><a href="{{ route('web.access.members') }}">Anggota Organisasi</a></li>
        <li><a href="{{ route('web.access.roles') }}">Role & Hak Akses</a></li>
    </ul>
    <ul id="learning-menu" class="dropdown-content">
        <li><a href="{{ route('web.attendance.index') }}">Attendance</a></li>
        <li><a href="{{ route('web.attendance.mine') }}">My attendance</a></li>
        <li><a href="{{ route('web.announcements.index') }}">Announcements</a></li>
        <li><a href="{{ route('web.announcements.mine') }}">My announcements</a></li>
        <li><a href="{{ route('web.assessments.available') }}">Available assessments</a></li>
        <li><a href="{{ route('web.assignments.available') }}">My assignments</a></li>
        <li><a href="{{ route('web.student-learning.catalog') }}">Katalog kursus</a></li>
        <li><a href="{{ route('web.student-learning.courses') }}">Kursus saya</a></li>
        <li><a href="{{ route('web.parent-learning.children') }}">Anak / siswa tertaut</a></li>
        <li><a href="{{ route('web.certificates.index') }}">Sertifikat saya</a></li>
    </ul>
    <ul id="reports-menu" class="dropdown-content">
        <li><a href="{{ route('web.reports.overview') }}">Overview</a></li>
        <li><a href="{{ route('web.reports.courses') }}">Course report</a></li>
        <li><a href="{{ route('web.reports.attendance') }}">Attendance report</a></li>
        <li><a href="{{ route('web.activity-logs.index') }}">Activity logs</a></li>
    </ul>
    <ul id="account-menu" class="dropdown-content">
        <li><a href="{{ route('web.organizations.index') }}">Pilih Organisasi</a></li>
        <li><a href="#!" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Logout</a></li>
    </ul>
    <form id="logout-form" method="POST" action="{{ route('web.logout') }}" style="display:none">@csrf</form>
    @endauth

    <main class="container-main">
        @if (session('success'))<div class="flash flash-success">{{ session('success') }}</div>@endif
        @if (session('warning'))<div class="flash flash-warning">{{ session('warning') }}</div>@endif
        @if (session('error'))<div class="flash flash-error">{{ session('error') }}</div>@endif
        @if ($errors->any())
            <div class="flash flash-error"><strong>Periksa kembali input berikut:</strong><ul class="browser-default">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </main>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            M.AutoInit();
        });
    </script>
    @stack('scripts')
</body>
</html>
