<nav><div class="nav-wrapper container">
    <a href="{{ route('web.dashboard') }}" class="brand-logo">{{ config('app.name', 'LMS') }}</a><a href="#" data-target="mobile-menu" class="sidenav-trigger"><i class="material-icons">menu</i></a>
    <ul class="right hide-on-med-and-down"><li><a href="{{ route('web.dashboard') }}">Dashboard</a></li>
    <li><a href="{{ route('web.notifications.index') }}">Notifikasi</a></li><li><a href="{{ route('web.friends.people') }}">Temukan Teman</a></li><li><a href="{{ route('web.friends.index') }}">Teman Saya</a></li><li><a href="{{ route('web.friends.requests') }}">Permintaan Teman</a></li>
        @if($canCourseView)<li><a href="{{ route('web.courses.index') }}">Kursus yang Diajar</a></li>@endif
        @if($canWeb('attendance.view'))<li><a href="{{ route('web.attendance.index') }}">Kehadiran</a></li>@endif
        @if($canWeb('announcement.view'))<li><a href="{{ route('web.announcements.index') }}">Pengumuman</a></li>@endif
        @if($canWeb('assessment.view'))<li><a href="{{ route('web.courses.index') }}">Asesmen Kursus</a></li>@endif
        @if($canWeb('assignment.view'))<li><a href="{{ route('web.courses.index') }}">Tugas Kursus</a></li>@endif
        <li><a href="{{ route('web.announcements.mine') }}">Kotak Masuk</a></li><li><a href="{{ route('web.billing.index') }}">Tagihan</a></li>
        <li><a href="#!" class="dropdown-trigger" data-target="account-menu">{{ auth()->user()->name }} <i class="material-icons right">arrow_drop_down</i></a></li>
    </ul></div></nav>
<ul id="mobile-menu" class="sidenav"><li><a href="{{ route('web.dashboard') }}">Dashboard</a></li><li><a href="{{ route('web.friends.people') }}">Temukan Teman</a></li><li><a href="{{ route('web.friends.index') }}">Teman Saya</a></li><li><a href="{{ route('web.friends.requests') }}">Permintaan Teman</a></li><li><a href="{{ route('web.notifications.index') }}">Notifikasi</a></li>
    @if($canCourseView)<li><a href="{{ route('web.courses.index') }}">Kursus yang Diajar</a></li>@endif
    @if($canWeb('attendance.view'))<li><a href="{{ route('web.attendance.index') }}">Kelola Kehadiran</a></li>@endif
    @if($canWeb('announcement.view'))<li><a href="{{ route('web.announcements.index') }}">Kelola Pengumuman</a></li>@endif
    @if($canWeb('assessment.view'))<li><a href="{{ route('web.courses.index') }}">Asesmen Kursus</a></li>@endif
    @if($canWeb('assignment.view'))<li><a href="{{ route('web.courses.index') }}">Tugas Kursus</a></li>@endif
    <li><a href="{{ route('web.announcements.mine') }}">Pengumuman Saya</a></li><li><a href="{{ route('web.organizations.index') }}">Organisasi</a></li><li><a href="{{ route('web.billing.index') }}">Tagihan</a></li>
    <li><div class="divider"></div></li><li><form method="POST" action="{{ route('web.logout') }}" class="center-align">@csrf<button class="btn red">Logout</button></form></li></ul>
<ul id="account-menu" class="dropdown-content"><li><a href="{{ route('web.organizations.index') }}">Pilih Organisasi</a></li><li><a href="#!" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Logout</a></li></ul><form id="logout-form" method="POST" action="{{ route('web.logout') }}" style="display:none">@csrf</form>