<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'LMS') · {{ config('app.name', 'LMS') }}</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.materialize.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css" rel="stylesheet">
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
        $layoutRole = auth()->user()->is_superadmin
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
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.materialize.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            M.AutoInit();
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
