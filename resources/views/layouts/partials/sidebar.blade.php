<aside class="lms-sidebar hide-on-med-and-down">
    <div class="sidebar-brand">
        <span class="brand-mark"><i class="material-icons">school</i></span>
        <span>{{ config('app.name', 'LMS') }}</span>
    </div>
    <div class="sidebar-profile">
        <div class="profile-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
        <div><strong>{{ auth()->user()->name }}</strong><small>{{ $activeRoleName ?: 'SUPERADMIN' }}</small></div>
    </div>
    @php $unreadLearningNotifications = auth()->user()->unreadNotifications()->where(fn ($query) => $query->where('data->organization_id', $activeOrganizationId)->orWhereNull('data->organization_id'))->count(); @endphp
    <a class="sidebar-link {{ request()->routeIs('web.notifications.*') ? 'active' : '' }}" href="{{ route('web.notifications.index') }}"><i class="material-icons">notifications</i>Notifikasi @if($unreadLearningNotifications)<span class="new badge red" data-badge-caption="">{{ $unreadLearningNotifications }}</span>@endif</a>
    <a class="sidebar-link {{ request()->routeIs('web.friends.people') ? 'active' : '' }}" href="{{ route('web.friends.people') }}"><i class="material-icons">person_search</i>Temukan Teman</a>
    <a class="sidebar-link {{ request()->routeIs('web.friends.index') ? 'active' : '' }}" href="{{ route('web.friends.index') }}"><i class="material-icons">group</i>Teman Saya</a>
    <a class="sidebar-link {{ request()->routeIs('web.friends.requests') ? 'active' : '' }}" href="{{ route('web.friends.requests') }}"><i class="material-icons">person_add</i>Permintaan Teman</a>
    <div class="sidebar-section">MENU UTAMA</div>
    <a class="sidebar-link {{ request()->routeIs('web.dashboard') ? 'active' : '' }}" href="{{ route('web.dashboard') }}"><i class="material-icons">dashboard</i>Dashboard</a>
    @if($layoutRole === 'platform')
        <a class="sidebar-link" href="{{ route('web.organizations.index') }}"><i class="material-icons">business</i>Organisasi</a>
        <a class="sidebar-link {{ request()->routeIs('web.platform.plans.*') ? 'active' : '' }}" href="{{ route('web.platform.plans.index') }}"><i class="material-icons">tune</i>Paket & Kuota LMS</a>
        <a class="sidebar-link" href="{{ route('web.billing.platform.queue') }}"><i class="material-icons">fact_check</i>Verifikasi Pembayaran</a>
        <a class="sidebar-link" href="{{ route('web.billing.platform.reconciliation') }}"><i class="material-icons">receipt_long</i>Rekonsiliasi</a>
    @elseif(in_array($layoutRole, ['admin', 'teacher'], true))
        @if($layoutRole === 'admin')<a class="sidebar-link" href="{{ route('web.organizations.index') }}"><i class="material-icons">business</i>Organisasi</a>@endif
        @if($canCourseView)<a class="sidebar-link {{ request()->routeIs('web.courses.*') ? 'active' : '' }}" href="{{ route('web.courses.index') }}"><i class="material-icons">menu_book</i>Kursus</a>@endif
        @if($canAcademicView)<a class="sidebar-link" href="{{ route('web.academic-years.index') }}"><i class="material-icons">event</i>Tahun Ajaran</a>@endif
        @if($canStructureView)
            <div class="sidebar-section">DATA SEKOLAH</div>
            @foreach(['departments'=>'Departemen','grade-levels'=>'Tingkat Kelas','classrooms'=>'Ruang Kelas','subjects'=>'Mata Pelajaran'] as $key=>$label)
                <a class="sidebar-link" href="{{ route('web.school-structure.index', $key) }}"><i class="material-icons">account_tree</i>{{ $label }}</a>
            @endforeach
        @endif
        @if($canRosterView)
            <div class="sidebar-section">ROSTER</div>
            @if($canWeb('teacher_assignment.view'))<a class="sidebar-link" href="{{ route('web.school-roster.teacher-assignments.index') }}"><i class="material-icons">assignment_ind</i>Penugasan Guru</a>@endif
            @if($canWeb('student_enrollment.view'))<a class="sidebar-link" href="{{ route('web.school-roster.student-enrollments.index') }}"><i class="material-icons">groups</i>Pendaftaran Siswa</a>@endif
            @if($canWeb('student_guardian.view'))<a class="sidebar-link" href="{{ route('web.school-roster.student-guardians.index') }}"><i class="material-icons">family_restroom</i>Orang Tua / Wali</a>@endif
        @endif
        @if($canAccessView)
            <div class="sidebar-section">MANAJEMEN AKSES</div>
            @if($canWeb('member.view'))<a class="sidebar-link" href="{{ route('web.access.members') }}"><i class="material-icons">people</i>Anggota</a>@endif
            @if($canWeb('role.view'))<a class="sidebar-link" href="{{ route('web.access.roles') }}"><i class="material-icons">admin_panel_settings</i>Role & Hak Akses</a>@endif
        @endif
        @if($canLearningAdminView)
            <div class="sidebar-section">PEMBELAJARAN</div>
            @if($canWeb('attendance.view'))<a class="sidebar-link" href="{{ route('web.attendance.index') }}"><i class="material-icons">fact_check</i>Kehadiran</a>@endif
            @if($canWeb('announcement.view'))<a class="sidebar-link" href="{{ route('web.announcements.index') }}"><i class="material-icons">campaign</i>Pengumuman</a>@endif
            @if($canWeb('assessment.view'))<a class="sidebar-link" href="{{ route('web.courses.index') }}"><i class="material-icons">quiz</i>Asesmen Kursus</a>@endif
            @if($canWeb('assignment.view'))<a class="sidebar-link" href="{{ route('web.courses.index') }}"><i class="material-icons">assignment</i>Tugas Kursus</a>@endif
        @endif
        <a class="sidebar-link {{ request()->routeIs('web.announcements.mine') ? 'active' : '' }}" href="{{ route('web.announcements.mine') }}"><i class="material-icons">inbox</i>Kotak Masuk Pengumuman</a>
        <a class="sidebar-link {{ request()->routeIs('web.billing.*') ? 'active' : '' }}" href="{{ route('web.billing.index') }}"><i class="material-icons">receipt_long</i>Tagihan</a>
        @if($canReportView || $canActivityView)
            <div class="sidebar-section">ANALISIS</div>
            @if($canReportView)<a class="sidebar-link" href="{{ route('web.reports.overview') }}"><i class="material-icons">bar_chart</i>Laporan</a>@endif
            @if($canActivityView)<a class="sidebar-link" href="{{ route('web.activity-logs.index') }}"><i class="material-icons">history</i>Log Aktivitas</a>@endif
        @endif
    @elseif($layoutRole === 'student')
        <a class="sidebar-link" href="{{ route('web.student-learning.catalog') }}"><i class="material-icons">explore</i>Katalog Kursus</a>
        <a class="sidebar-link" href="{{ route('web.student-learning.courses') }}"><i class="material-icons">menu_book</i>Kursus Saya</a>
        <a class="sidebar-link {{ request()->routeIs('web.student-learning.bookmarks') ? 'active' : '' }}" href="{{ route('web.student-learning.bookmarks') }}"><i class="material-icons">bookmark</i>Bookmark Saya</a>
        <a class="sidebar-link" href="{{ route('web.assignments.available') }}"><i class="material-icons">assignment</i>Tugas</a>
        <a class="sidebar-link" href="{{ route('web.assessments.available') }}"><i class="material-icons">quiz</i>Asesmen</a>
        <a class="sidebar-link" href="{{ route('web.attendance.mine') }}"><i class="material-icons">fact_check</i>Kehadiran Saya</a>
        <a class="sidebar-link" href="{{ route('web.announcements.mine') }}"><i class="material-icons">inbox</i>Pengumuman Saya</a>
        <a class="sidebar-link" href="{{ route('web.certificates.index') }}"><i class="material-icons">workspace_premium</i>Sertifikat</a>
        <a class="sidebar-link" href="{{ route('web.billing.index') }}"><i class="material-icons">receipt_long</i>Tagihan</a>
    @elseif($layoutRole === 'parent')
        <a class="sidebar-link" href="{{ route('web.parent-learning.children') }}"><i class="material-icons">family_restroom</i>Anak Tertaut & Progres</a>
        <a class="sidebar-link" href="{{ route('web.announcements.mine') }}"><i class="material-icons">inbox</i>Pengumuman</a>
        <a class="sidebar-link" href="{{ route('web.billing.index') }}"><i class="material-icons">receipt_long</i>Tagihan</a>
    @endif
    <div class="sidebar-bottom">
        <a class="sidebar-link" href="{{ route('web.organizations.index') }}"><i class="material-icons">swap_horiz</i>Ganti Organisasi</a>
        <form method="POST" action="{{ route('web.logout') }}">@csrf<button type="submit" class="sidebar-link sidebar-logout"><i class="material-icons">logout</i>Keluar</button></form>
    </div>
</aside>