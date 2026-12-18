<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'LMS') · {{ config('app.name', 'LMS') }}</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css" rel="stylesheet">
    <style>
        :root { --lms-primary:#263b53; --lms-accent:#1976d2; --lms-bg:#f4f6fa; }
        body { background:var(--lms-bg); color:#263238; font-size:15px; }
        nav { background:var(--lms-primary); box-shadow:0 2px 10px rgba(25,42,62,.12); }
        nav .brand-logo { font-size:1.3rem; font-weight:600; letter-spacing:.2px; }
        nav ul a { font-size:.92rem; }
        .sidenav { padding-top:8px; }
        .sidenav li>a { color:#263238; font-size:.96rem; }
        .page-title { margin:0 0 22px; font-size:1.9rem; line-height:1.25; font-weight:600; color:#263b53; }
        .container-main { width:92%; max-width:1440px; margin:0 auto; padding:30px 0 52px; min-height:calc(100vh - 64px); }
        .card { border-radius:12px; box-shadow:0 2px 12px rgba(32,50,70,.06); }
        .card .card-content { padding:22px; }
        .card .card-title { color:#263b53; font-weight:600; }
        .card .card-action { border-radius:0 0 12px 12px; }
        .btn, .btn-small { background:var(--lms-accent); border-radius:7px; text-transform:none; box-shadow:none; font-weight:500; }
        .btn:hover, .btn-small:hover { background:#1565c0; box-shadow:0 3px 8px rgba(25,118,210,.2); }
        .btn-flat { text-transform:none; border-radius:7px; }
        .inline-form { display:inline-block; }
        .term-row { margin:10px 0 0; padding:8px 0; border-bottom:1px solid #eee; }
        .text-small { font-size:.85rem; }
        .pagination li.active { background:var(--lms-accent); border-radius:5px; }
        .flash { margin-bottom:18px; border-radius:8px; padding:14px 18px; border:1px solid transparent; }
        .flash-success { background:#e8f5e9; color:#2e7d32; border-color:#c8e6c9; }
        .flash-warning { background:#fff8e1; color:#8d6e00; border-color:#ffecb3; }
        .flash-error { background:#ffebee; color:#c62828; border-color:#ffcdd2; }
        .modal { max-height:88%; border-radius:12px; }
        .input-field input:focus, .input-field textarea:focus { border-bottom:1px solid var(--lms-accent)!important; box-shadow:0 1px 0 0 var(--lms-accent)!important; }
        .responsive-table { overflow-x:auto; }
        table.highlight>tbody>tr:hover { background:#f5f8fc; }
        .collection { border-radius:9px; overflow:hidden; }
        .dropdown-content { min-width:210px; border-radius:8px; padding:5px 0; }
        .dropdown-content li>a { color:#263b53; font-size:.9rem; }
        @media (max-width:992px) { nav .brand-logo { left:0; transform:none; } }
        @media (max-width:600px) {
            .page-title { font-size:1.55rem; margin-bottom:18px; }
            .container-main { width:94%; padding:22px 0 36px; }
            .card .card-content { padding:17px; }
            .btn, .btn-small { margin-bottom:5px; }
        }
    </style>
    @stack('styles')
</head>
<body>
    @auth
    @php
        $activeOrganizationId = session('active_organization_id');
        $activeMembership = $activeOrganizationId
            ? auth()->user()->organizations()->whereKey($activeOrganizationId)->wherePivot('status', 'ACTIVE')->first()
            : null;
        $activeRole = $activeMembership?->pivot?->role_id
            ? $activeMembership->roles()->whereKey($activeMembership->pivot->role_id)->with('permissions')->first()
            : null;
        $webPermissions = $activeRole?->permissions->pluck('name')->all() ?? [];
        $canWeb = fn (string $permission): bool => in_array($permission, $webPermissions, true);
        $canCourseView = $canWeb('course.view');
        $canAcademicView = $canWeb('academic_year.view');
        $canStructureView = $canWeb('school_structure.view');
        $canRosterView = $canWeb('teacher_assignment.view') || $canWeb('student_enrollment.view') || $canWeb('student_guardian.view');
        $canAccessView = $canWeb('member.view') || $canWeb('role.view');
        $canLearningAdminView = $canWeb('attendance.view') || $canWeb('announcement.view') || $canWeb('assessment.view') || $canWeb('assignment.view');
        $canReportView = $canWeb('report.view');
        $canActivityView = $canWeb('activity.view');
        $activeRoleName = strtoupper((string) ($activeMembership?->pivot?->role ?? $activeRole?->name ?? ''));
        $isStudent = $activeRoleName === 'STUDENT';
        $isParent = $activeRoleName === 'PARENT';
        $isTeacher = $activeRoleName === 'TEACHER';
        $canLearnerView = $isStudent;
        $canParentView = $isParent;
        $canPersonalLearningView = $canLearnerView || $canParentView || $isTeacher;
        $canLearningMenuView = $canLearningAdminView || $canPersonalLearningView;
    @endphp
    <nav>
        <div class="nav-wrapper container">
            <a href="{{ route('web.dashboard') }}" class="brand-logo">{{ config('app.name', 'LMS') }}</a>
            <a href="#" data-target="mobile-menu" class="sidenav-trigger"><i class="material-icons">menu</i></a>
            <ul class="right hide-on-med-and-down">
                <li><a href="{{ route('web.dashboard') }}">Dashboard</a></li>
                <li><a href="{{ route('web.organizations.index') }}">Organisasi</a></li>
                @if($canCourseView)<li><a href="{{ route('web.courses.index') }}">Kursus</a></li>@endif
                @if($canAcademicView)<li><a href="{{ route('web.academic-years.index') }}">Tahun Ajaran</a></li>@endif
                @if($canStructureView)<li><a class="dropdown-trigger" href="#!" data-target="structure-menu">Struktur Sekolah <i class="material-icons right">arrow_drop_down</i></a></li>@endif
                @if($canRosterView)<li><a class="dropdown-trigger" href="#!" data-target="roster-menu">Roster <i class="material-icons right">arrow_drop_down</i></a></li>@endif
                @if($canAccessView)<li><a class="dropdown-trigger" href="#!" data-target="access-menu">Akses <i class="material-icons right">arrow_drop_down</i></a></li>@endif
                @if($canLearningMenuView)<li><a class="dropdown-trigger" href="#!" data-target="learning-menu">Pembelajaran <i class="material-icons right">arrow_drop_down</i></a></li>@endif
                @if($canReportView || $canActivityView)<li><a class="dropdown-trigger" href="#!" data-target="reports-menu">Laporan <i class="material-icons right">arrow_drop_down</i></a></li>@endif
                @if($canLearnerView)<li><a href="{{ route('web.certificates.index') }}">Sertifikat saya</a></li>@endif
        @if($canWeb('attendance.view'))<li><a href="{{ route('web.attendance.index') }}">Kelola Kehadiran</a></li>@endif
        @if($canWeb('announcement.view'))<li><a href="{{ route('web.announcements.index') }}">Kelola Pengumuman</a></li>@endif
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
        @if($canCourseView)<li><a href="{{ route('web.courses.index') }}">Kursus</a></li>@endif
        @if($canAcademicView)<li><a href="{{ route('web.academic-years.index') }}">Tahun Ajaran</a></li>@endif
        @if($canStructureView)
            <li><a href="{{ route('web.school-structure.index', 'departments') }}">Departemen</a></li>
            <li><a href="{{ route('web.school-structure.index', 'grade-levels') }}">Tingkat Kelas</a></li>
            <li><a href="{{ route('web.school-structure.index', 'classrooms') }}">Ruang Kelas</a></li>
            <li><a href="{{ route('web.school-structure.index', 'subjects') }}">Mata Pelajaran</a></li>
        @endif
        @if($canWeb('member.view'))<li><a href="{{ route('web.access.members') }}">Anggota</a></li>@endif
        @if($canWeb('role.view'))<li><a href="{{ route('web.access.roles') }}">Role & Hak Akses</a></li>@endif
        @if($canRosterView)
            @if($canWeb('teacher_assignment.view'))<li><a href="{{ route('web.school-roster.teacher-assignments.index') }}">Penugasan Guru</a></li>@endif
            @if($canWeb('student_enrollment.view'))<li><a href="{{ route('web.school-roster.student-enrollments.index') }}">Pendaftaran Siswa</a></li>@endif
            @if($canWeb('student_guardian.view'))<li><a href="{{ route('web.school-roster.student-guardians.index') }}">Orang Tua / Wali</a></li>@endif
        @endif
        <li><a href="{{ route('web.billing.index') }}">Tagihan</a></li>
        @if(auth()->user()->is_superadmin)
            <li><a href="{{ route('web.billing.platform.queue') }}">Verifikasi Langganan</a></li>
            <li><a href="{{ route('web.billing.platform.reconciliation') }}">Rekonsiliasi & Refund</a></li>
        @endif
        @if($canLearnerView)
            <li><a href="{{ route('web.student-learning.catalog') }}">Katalog Kursus</a></li>
            <li><a href="{{ route('web.student-learning.courses') }}">Kursus Saya</a></li>
            <li><a href="{{ route('web.attendance.mine') }}">Kehadiran Saya</a></li>
            <li><a href="{{ route('web.assessments.available') }}">Asesmen</a></li>
            <li><a href="{{ route('web.assignments.available') }}">Tugas</a></li>
            <li><a href="{{ route('web.certificates.index') }}">Sertifikat Saya</a></li>
        @endif
        @if($canParentView)
            <li><a href="{{ route('web.parent-learning.children') }}">Anak / Siswa Tertaut</a></li>
        @endif
        @if($canPersonalLearningView)
            <li><a href="{{ route('web.announcements.mine') }}">Pengumuman Saya</a></li>
        @endif
        <li><div class="divider"></div></li>
        <li>
            <form method="POST" action="{{ route('web.logout') }}" class="center-align">@csrf
                <button class="btn red">Logout</button>
            </form>
        </li>
    </ul>
    @if($canStructureView)
    <ul id="structure-menu" class="dropdown-content">
        <li><a href="{{ route('web.school-structure.index', 'departments') }}">Departemen</a></li>
        <li><a href="{{ route('web.school-structure.index', 'grade-levels') }}">Tingkat Kelas</a></li>
        <li><a href="{{ route('web.school-structure.index', 'classrooms') }}">Ruang Kelas</a></li>
        <li><a href="{{ route('web.school-structure.index', 'subjects') }}">Mata Pelajaran</a></li>
    </ul>
    @endif
    @if($canRosterView)
    <ul id="roster-menu" class="dropdown-content">
        @if($canWeb('teacher_assignment.view'))<li><a href="{{ route('web.school-roster.teacher-assignments.index') }}">Penugasan Guru</a></li>@endif
        @if($canWeb('student_enrollment.view'))<li><a href="{{ route('web.school-roster.student-enrollments.index') }}">Pendaftaran Siswa</a></li>@endif
        @if($canWeb('student_guardian.view'))<li><a href="{{ route('web.school-roster.student-guardians.index') }}">Orang Tua / Wali</a></li>@endif
    </ul>
    @endif
    @if($canAccessView)
    <ul id="access-menu" class="dropdown-content">
        @if($canWeb('member.view'))<li><a href="{{ route('web.access.members') }}">Anggota Organisasi</a></li>@endif
        @if($canWeb('role.view'))<li><a href="{{ route('web.access.roles') }}">Role & Hak Akses</a></li>@endif
    </ul>
    @endif
    @if($canLearningMenuView)
    <ul id="learning-menu" class="dropdown-content">
        @if($canWeb('attendance.view'))<li><a href="{{ route('web.attendance.index') }}">Kelola Kehadiran</a></li>@endif
        @if($canWeb('announcement.view'))<li><a href="{{ route('web.announcements.index') }}">Kelola Pengumuman</a></li>@endif
        @if($canLearnerView)
            <li><a href="{{ route('web.student-learning.catalog') }}">Katalog Kursus</a></li>
            <li><a href="{{ route('web.student-learning.courses') }}">Kursus Saya</a></li>
            <li><a href="{{ route('web.attendance.mine') }}">Kehadiran Saya</a></li>
            <li><a href="{{ route('web.assessments.available') }}">Asesmen</a></li>
            <li><a href="{{ route('web.assignments.available') }}">Tugas Saya</a></li>
            <li><a href="{{ route('web.certificates.index') }}">Sertifikat Saya</a></li>
        @endif
        @if($canParentView)<li><a href="{{ route('web.parent-learning.children') }}">Anak / Siswa Tertaut</a></li>@endif
        @if($canPersonalLearningView)<li><a href="{{ route('web.announcements.mine') }}">Pengumuman Saya</a></li>@endif
    </ul>
    @endif
    @if($canReportView || $canActivityView)
    <ul id="reports-menu" class="dropdown-content">
        @if($canReportView)
            <li><a href="{{ route('web.reports.overview') }}">Overview</a></li>
            <li><a href="{{ route('web.reports.courses') }}">Course report</a></li>
            <li><a href="{{ route('web.reports.attendance') }}">Attendance report</a></li>
        @endif
        @if($canActivityView)<li><a href="{{ route('web.activity-logs.index') }}">Activity logs</a></li>@endif
    </ul>
    @endif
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
