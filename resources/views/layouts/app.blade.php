<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'LMS') · {{ config('app.name', 'LMS') }}</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.materialize.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css" rel="stylesheet">
    <style>
        :root { --lms-primary:#263b53; --lms-accent:#1976d2; --lms-bg:#f4f6fa; }
        body { background:var(--lms-bg); color:#263238; font-size:15px; }
        nav { background:var(--lms-primary); box-shadow:0 2px 10px rgba(25,42,62,.12); }
        nav .brand-logo { font-size:1.3rem; font-weight:600; letter-spacing:.2px; }
        nav ul a { font-size:.92rem; }
        .sidenav { padding-top:8px; }
        .lms-sidebar { position:fixed; z-index:900; top:64px; bottom:0; left:0; width:252px; overflow-y:auto; background:#fff; border-right:1px solid #e8edf3; padding:18px 14px 22px; }
        .sidebar-brand { display:flex; align-items:center; gap:11px; padding:4px 10px 20px; color:#263b53; font-size:1.12rem; font-weight:700; }
        .brand-mark { display:flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:11px; color:#fff; background:#1976d2; }
        .sidebar-profile { display:flex; align-items:center; gap:11px; padding:14px 10px; margin-bottom:16px; background:#f4f7fb; border-radius:10px; color:#263b53; }
        .profile-avatar { display:flex; align-items:center; justify-content:center; width:38px; height:38px; flex:none; border-radius:50%; background:#dceafe; color:#1769aa; font-weight:700; }
        .sidebar-profile strong,.sidebar-profile small { display:block; max-width:150px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .sidebar-profile small { margin-top:3px; color:#789; font-size:.76rem; }
        .sidebar-section { padding:15px 10px 7px; color:#91a0b2; font-size:.68rem; font-weight:700; letter-spacing:1px; }
        .sidebar-link { display:flex; align-items:center; gap:12px; min-height:42px; padding:9px 11px; margin:2px 0; border-radius:8px; color:#536477; font-size:.88rem; transition:background .15s,color .15s; }
        .sidebar-link i { color:#8293a6; font-size:19px; }
        .sidebar-link:hover,.sidebar-link.active { background:#eaf3ff; color:#1769aa; }
        .sidebar-link.active { font-weight:600; }
        .sidebar-link.active i { color:#1976d2; }
        .sidebar-bottom { margin-top:20px; padding-top:12px; border-top:1px solid #edf0f4; }
        .sidebar-bottom form { margin:0; }
        .sidebar-logout { width:100%; border:0; background:transparent; text-align:left; cursor:pointer; font-family:inherit; }
        @media (min-width:993px) { body.lms-authenticated { padding-left:252px; } body.lms-authenticated nav .nav-wrapper.container { width:96%; } body.lms-authenticated nav .right.hide-on-med-and-down { display:block!important; } body.lms-authenticated nav .right.hide-on-med-and-down > li:not(:last-child) { display:none; } body.lms-authenticated .container-main { width:94%; } }
        @media (max-width:992px) { .lms-sidebar { display:none; } }
        .sidenav li>a { color:#263238; font-size:.96rem; }
        .dashboard-hero { position:relative; overflow:hidden; padding:24px 24px 12px; margin:0 0 24px; border-radius:16px; background:linear-gradient(115deg,#173b63 0%,#1976d2 68%,#4f9de8 100%); box-shadow:0 10px 28px rgba(25,91,153,.18); }
        .dashboard-hero:after { content:""; position:absolute; width:260px; height:260px; right:8%; top:-150px; border:34px solid rgba(255,255,255,.08); border-radius:50%; pointer-events:none; }
        .dashboard-hero .page-title { color:#fff; margin:8px 0 5px; }
        .dashboard-eyebrow { color:rgba(255,255,255,.72); font-size:.72rem; letter-spacing:1.4px; font-weight:700; }
        .dashboard-welcome { color:rgba(255,255,255,.86); margin:0 0 16px; }
        .dashboard-hero .dashboard-switch { color:#fff!important; border:1px solid rgba(255,255,255,.45); border-radius:8px; margin-top:14px; }
        .dashboard-hero .dashboard-switch:hover { background:rgba(255,255,255,.12); }
        .dashboard-hero .col { position:relative; z-index:1; }
        .dashboard-hero .right-align { padding-top:14px; }
        .page-title { margin:0 0 22px; font-size:1.9rem; line-height:1.25; font-weight:600; color:#263b53; }
        .container-main { width:92%; max-width:1440px; margin:0 auto; padding:30px 0 52px; min-height:calc(100vh - 64px); }
        .dashboard-chart-card { margin:0 0 24px; }
        .dashboard-chart-total { color:#1d5f9e; font-size:1.7rem; font-weight:700; }
        .dashboard-chart { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); gap:12px; align-items:end; min-height:180px; padding-top:8px; }
        .dashboard-chart-column { display:flex; flex-direction:column; align-items:center; gap:6px; min-width:0; }
        .dashboard-chart-value { color:#526579; font-size:.78rem; font-weight:600; }
        .dashboard-chart-track { display:flex; align-items:flex-end; width:min(100%,48px); height:112px; overflow:hidden; border-radius:8px 8px 3px 3px; background:#edf3fa; }
        .dashboard-chart-track span { display:block; width:100%; min-height:2px; border-radius:8px 8px 3px 3px; background:linear-gradient(180deg,#54a5ec,#1976d2); }
        .dashboard-chart-label { color:#526579; font-size:.78rem; font-weight:600; }
        .dashboard-chart-date { color:#9aa8b7; font-size:.68rem; }
        @media (max-width:600px) { .dashboard-chart { gap:5px; } .dashboard-chart-track { height:88px; width:75%; } .dashboard-chart-date { font-size:.6rem; } }
        .dashboard-hero + .row .card { min-height:142px; border:1px solid #edf1f6; }
        .dashboard-hero + .row .card .grey-text { font-size:.82rem; font-weight:500; }
        .dashboard-hero + .row .card h3 { margin:12px 0 8px; color:#1d5f9e; font-size:2.15rem; font-weight:700; }
        .dashboard-hero + .row .card h5 { margin:12px 0 8px; color:#1d5f9e; font-weight:650; }
        .dashboard-hero + .row .card a { font-size:.86rem; font-weight:600; }
        .dashboard-hero ~ .row .card .card-title { display:block; margin-bottom:16px; }
        .dashboard-hero ~ .row .card .divider { margin:10px 0; }
        .dashboard-hero ~ .row .card p { line-height:1.55; }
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
        .ts-wrapper { width:100%; margin-top:0; }
        .ts-control { min-height:3rem; padding:8px 10px; border:0; border-bottom:1px solid #9e9e9e; border-radius:0; background:transparent; box-shadow:none; font-size:1rem; }
        .ts-wrapper.focus .ts-control { border-bottom:2px solid var(--lms-accent); box-shadow:0 1px 0 0 var(--lms-accent); }
        .ts-dropdown { z-index:1100; border-radius:8px; box-shadow:0 5px 18px rgba(20,40,60,.16); }
        .ts-wrapper.single .ts-control:after { border-color:#607d8b transparent transparent; }
        .input-field input:focus, .input-field textarea:focus { border-bottom:1px solid var(--lms-accent)!important; box-shadow:0 1px 0 0 var(--lms-accent)!important; }
        .responsive-table { overflow-x:auto; }
        .dataTables_wrapper { margin-top:12px; }
        .dataTables_wrapper .dataTables_filter input { width:auto; margin-left:8px; }
        .dataTables_wrapper .dataTables_length select { display:inline-block; width:auto; height:2.2rem; }
        .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate { font-size:.9rem; padding-top:14px; }
        table.dataTable thead th { white-space:nowrap; }
        @media (max-width:600px) { .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_length { text-align:left; float:none; margin-bottom:10px; } .dataTables_wrapper .dataTables_filter input { max-width:170px; } }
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
<body class="@auth lms-authenticated @endauth" >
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
        $isPlatformUser = auth()->user()->is_superadmin
            || auth()->user()->hasGlobalPermission('platform.dashboard.view')
            || auth()->user()->hasGlobalPermission('platform.role.view');
        $layoutRole = $isPlatformUser
            ? 'platform'
            : match ($activeRoleName) {
                'OWNER', 'ADMIN' => 'admin',
                'TEACHER' => 'teacher',
                'STUDENT' => 'student',
                'PARENT' => 'parent',
                default => 'admin',
            };
    @endphp
    @include('layouts.roles.' . $layoutRole)
    @include('layouts.partials.sidebar')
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
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.materialize.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            M.AutoInit();
            M.updateTextFields();

            if (typeof TomSelect !== 'undefined') {
                document.querySelectorAll('select.js-searchable').forEach(function (select) {
                    const materializeSelect = M.FormSelect.getInstance(select);
                    if (materializeSelect) materializeSelect.destroy();

                    const label = select.closest('.input-field')?.querySelector('label');
                    if (label) label.classList.add('active');

                    if (!select.tomselect) {
                        new TomSelect(select, {
                            create: false,
                            allowEmptyOption: true,
                            maxOptions: 500,
                            closeAfterSelect: true,
                            placeholder: select.dataset.placeholder || 'Ketik untuk mencari...',
                            render: {
                                no_results: function () {
                                    return '<div class="no-results">Data tidak ditemukan</div>';
                                }
                            }
                        });
                    }
                });
            }

            const validationDetailsId = @json(old('_details'));
            if (validationDetailsId) {
                const validationDetails = document.getElementById(validationDetailsId);
                if (validationDetails) validationDetails.open = true;
            }

            const validationModalId = @json(old('_modal'));
            if (validationModalId) {
                const validationModal = document.getElementById(validationModalId);
                if (validationModal) {
                    (M.Modal.getInstance(validationModal) || M.Modal.init(validationModal)).open();
                }
            }

            $('.js-datatable').each(function () {
                if ($.fn.DataTable.isDataTable(this)) return;
                $(this).DataTable({
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    ordering: true,
                    searching: true,
                    responsive: true,
                    autoWidth: false,
                    language: {
                        search: 'Cari:',
                        lengthMenu: 'Tampilkan _MENU_ data',
                        info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                        infoEmpty: 'Tidak ada data',
                        zeroRecords: 'Data tidak ditemukan',
                        emptyTable: 'Belum ada data',
                        paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                    },
                    columnDefs: [{ targets: 'no-sort', orderable: false, searchable: false }]
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
