<nav>
    <div class="nav-wrapper container">
        <a href="{{ route('web.dashboard') }}" class="brand-logo">{{ config('app.name', 'LMS') }}</a>
        <a href="#" data-target="mobile-menu" class="sidenav-trigger"><i class="material-icons">menu</i></a>
        <ul class="right hide-on-med-and-down">
            <li><a href="{{ route('web.dashboard') }}">Dashboard</a></li>
    <li><a href="{{ route('web.notifications.index') }}">Notifikasi</a></li><li><a href="{{ route('web.friends.people') }}">Temukan Teman</a></li><li><a href="{{ route('web.friends.index') }}">Teman Saya</a></li><li><a href="{{ route('web.friends.requests') }}">Permintaan Teman</a></li>
            <li><a href="{{ route('web.organizations.index') }}">Organisasi</a></li>
            @if($canCourseView)<li><a href="{{ route('web.courses.index') }}">Kursus</a></li>@endif
            @if($canAcademicView)<li><a href="{{ route('web.academic-years.index') }}">Tahun Ajaran</a></li>@endif
            @if($canStructureView)<li><a class="dropdown-trigger" href="#!" data-target="structure-menu">Struktur Sekolah <i class="material-icons right">arrow_drop_down</i></a></li>@endif
            @if($canRosterView)<li><a class="dropdown-trigger" href="#!" data-target="roster-menu">Roster <i class="material-icons right">arrow_drop_down</i></a></li>@endif
            @if($canAccessView)<li><a class="dropdown-trigger" href="#!" data-target="access-menu">Akses <i class="material-icons right">arrow_drop_down</i></a></li>@endif
            @if($canLearningAdminView)<li><a class="dropdown-trigger" href="#!" data-target="learning-menu">Pembelajaran <i class="material-icons right">arrow_drop_down</i></a></li>@endif
            @if($canReportView || $canActivityView)<li><a class="dropdown-trigger" href="#!" data-target="reports-menu">Laporan <i class="material-icons right">arrow_drop_down</i></a></li>@endif
            <li><a href="{{ route('web.billing.index') }}">Tagihan</a></li>
            <li><a href="#!" class="dropdown-trigger" data-target="account-menu">{{ auth()->user()->name }} <i class="material-icons right">arrow_drop_down</i></a></li>
        </ul>
    </div>
</nav>
<ul id="mobile-menu" class="sidenav">
    <li><a href="{{ route('web.dashboard') }}">Dashboard</a></li><li><a href="{{ route('web.friends.people') }}">Temukan Teman</a></li><li><a href="{{ route('web.friends.index') }}">Teman Saya</a></li><li><a href="{{ route('web.friends.requests') }}">Permintaan Teman</a></li><li><a href="{{ route('web.notifications.index') }}">Notifikasi</a></li><li><a href="{{ route('web.organizations.index') }}">Organisasi</a></li>
    @if($canCourseView)<li><a href="{{ route('web.courses.index') }}">Kursus</a></li>@endif
    @if($canAcademicView)<li><a href="{{ route('web.academic-years.index') }}">Tahun Ajaran</a></li>@endif
    @if($canStructureView)
        @foreach(['departments'=>'Departemen','grade-levels'=>'Tingkat Kelas','classrooms'=>'Ruang Kelas','subjects'=>'Mata Pelajaran'] as $key=>$label)<li><a href="{{ route('web.school-structure.index',$key) }}">{{ $label }}</a></li>@endforeach
    @endif
    @if($canRosterView)
        @if($canWeb('teacher_assignment.view'))<li><a href="{{ route('web.school-roster.teacher-assignments.index') }}">Penugasan Guru</a></li>@endif
        @if($canWeb('student_enrollment.view'))<li><a href="{{ route('web.school-roster.student-enrollments.index') }}">Pendaftaran Siswa</a></li>@endif
        @if($canWeb('student_guardian.view'))<li><a href="{{ route('web.school-roster.student-guardians.index') }}">Orang Tua / Wali</a></li>@endif
    @endif
    @if($canAccessView)
        @if($canWeb('member.view'))<li><a href="{{ route('web.access.members') }}">Anggota</a></li>@endif
        @if($canWeb('role.view'))<li><a href="{{ route('web.access.roles') }}">Role & Hak Akses</a></li>@endif
    @endif
    @if($canLearningAdminView)
        @if($canWeb('attendance.view'))<li><a href="{{ route('web.attendance.index') }}">Kelola Kehadiran</a></li>@endif
        @if($canWeb('announcement.view'))<li><a href="{{ route('web.announcements.index') }}">Kelola Pengumuman</a></li>@endif
        @if($canWeb('assessment.view'))<li><a href="{{ route('web.courses.index') }}">Asesmen Kursus</a></li>@endif
        @if($canWeb('assignment.view'))<li><a href="{{ route('web.courses.index') }}">Tugas Kursus</a></li>@endif
    @endif
    @if($canReportView)<li><a href="{{ route('web.reports.overview') }}">Laporan</a></li>@endif
    @if($canActivityView)<li><a href="{{ route('web.activity-logs.index') }}">Log Aktivitas</a></li>@endif
    <li><a href="{{ route('web.billing.index') }}">Tagihan</a></li>
    <li><div class="divider"></div></li><li><form method="POST" action="{{ route('web.logout') }}" class="center-align">@csrf<button class="btn red">Logout</button></form></li>
</ul>
@if($canStructureView)<ul id="structure-menu" class="dropdown-content">@foreach(['departments'=>'Departemen','grade-levels'=>'Tingkat Kelas','classrooms'=>'Ruang Kelas','subjects'=>'Mata Pelajaran'] as $key=>$label)<li><a href="{{ route('web.school-structure.index',$key) }}">{{ $label }}</a></li>@endforeach</ul>@endif
@if($canRosterView)<ul id="roster-menu" class="dropdown-content">
    @if($canWeb('teacher_assignment.view'))<li><a href="{{ route('web.school-roster.teacher-assignments.index') }}">Penugasan Guru</a></li>@endif
    @if($canWeb('student_enrollment.view'))<li><a href="{{ route('web.school-roster.student-enrollments.index') }}">Pendaftaran Siswa</a></li>@endif
    @if($canWeb('student_guardian.view'))<li><a href="{{ route('web.school-roster.student-guardians.index') }}">Orang Tua / Wali</a></li>@endif
</ul>@endif
@if($canAccessView)<ul id="access-menu" class="dropdown-content">
    @if($canWeb('member.view'))<li><a href="{{ route('web.access.members') }}">Anggota Organisasi</a></li>@endif
    @if($canWeb('role.view'))<li><a href="{{ route('web.access.roles') }}">Role & Hak Akses</a></li>@endif
</ul>@endif
@if($canLearningAdminView)<ul id="learning-menu" class="dropdown-content">
    @if($canWeb('attendance.view'))<li><a href="{{ route('web.attendance.index') }}">Kelola Kehadiran</a></li>@endif
    @if($canWeb('announcement.view'))<li><a href="{{ route('web.announcements.index') }}">Kelola Pengumuman</a></li>@endif
    @if($canWeb('assessment.view'))<li><a href="{{ route('web.courses.index') }}">Asesmen Kursus</a></li>@endif
    @if($canWeb('assignment.view'))<li><a href="{{ route('web.courses.index') }}">Tugas Kursus</a></li>@endif
</ul>@endif
@if($canReportView || $canActivityView)<ul id="reports-menu" class="dropdown-content">
    @if($canReportView)<li><a href="{{ route('web.reports.overview') }}">Ringkasan</a></li><li><a href="{{ route('web.reports.courses') }}">Laporan Kursus</a></li><li><a href="{{ route('web.reports.attendance') }}">Laporan Kehadiran</a></li>@endif
    @if($canActivityView)<li><a href="{{ route('web.activity-logs.index') }}">Log Aktivitas</a></li>@endif
</ul>@endif
<ul id="account-menu" class="dropdown-content"><li><a href="{{ route('web.organizations.index') }}">Pilih Organisasi</a></li><li><a href="#!" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Logout</a></li></ul>
<form id="logout-form" method="POST" action="{{ route('web.logout') }}" style="display:none">@csrf</form>