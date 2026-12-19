@extends('layouts.app')

@php
    $labels = ['teacher-assignments' => 'Penugasan Guru', 'student-enrollments' => 'Pendaftaran Siswa', 'student-guardians' => 'Orang Tua / Wali'];
    $label = $labels[$resource];
@endphp

@php
    $organizationId = request()->attributes->get('activeOrganization')->id;
    $managePermission = ['teacher-assignments' => 'teacher_assignment.manage', 'student-enrollments' => 'student_enrollment.manage', 'student-guardians' => 'student_guardian.manage'][$resource];
    $isTeacher = auth()->user()->hasOrganizationRole($organizationId, ['TEACHER']);
    $canManage = auth()->user()->hasOrganizationPermission($organizationId, $managePermission)
        && (!$isTeacher || $resource === 'student-enrollments');
@endphp

@section('title', $label)

@section('content')
<div class="row valign-wrapper">
    <div class="col s12 m8"><h4 class="page-title">{{ $label }}</h4><p class="grey-text">Kelola data roster dalam organisasi aktif.</p></div>
    @if($canManage)<div class="col s12 m4 right-align"><a href="#roster-create" class="btn modal-trigger"><i class="material-icons left">add</i>Tambah Data</a></div>@endif
</div>

<div class="card"><div class="card-content">
    <table class="highlight responsive-table js-datatable">
        <thead><tr>
            @if($resource === 'teacher-assignments')
                <th>Guru</th><th>Mata Pelajaran</th><th>Kelas</th><th>Tahun Ajaran</th><th>Semester</th>
            @elseif($resource === 'student-enrollments')
                <th>Siswa</th><th>Kelas</th><th>Tahun Ajaran</th><th>Tanggal Daftar</th>
            @else
                <th>Siswa</th><th>Orang Tua / Wali</th><th>Hubungan</th><th>Utama</th>
            @endif
            <th>Status</th>@if($canManage)<th class="right-align">Aksi</th>@endif
        </tr></thead>
        <tbody>
        @forelse($records as $record)
            <tr>
                @if($resource === 'teacher-assignments')
                    <td>{{ $record->teacher?->name }}</td><td>{{ $record->subject?->name }}</td><td>{{ $record->classroom?->name }}</td><td>{{ $record->academicYear?->name }}</td><td>{{ $record->academicTerm?->name ?? '—' }}</td>
                @elseif($resource === 'student-enrollments')
                    <td>{{ $record->student?->name }}</td><td>{{ $record->classroom?->name }}</td><td>{{ $record->academicYear?->name }}</td><td>{{ $record->enrolled_at?->format('d M Y') ?? '—' }}</td>
                @else
                    <td>{{ $record->student?->name }}</td><td>{{ $record->guardian?->name }}</td><td>{{ $record->relationship ?? '—' }}</td><td>@if($record->is_primary)<span class="new badge green" data-badge-caption="Ya"></span>@else—@endif</td>
                @endif
                <td>{{ $record->status }}</td>
                @if($canManage)<td class="right-align">
                    <a href="#roster-edit-{{ $record->id }}" class="btn-flat blue-text modal-trigger">Edit</a>
                    <form method="POST" action="{{ route('web.school-roster.'.$resource.'.destroy', $record->id) }}" class="inline-form" onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus</button></form>
                </td>@endif
            </tr>
        @empty
            <tr><td colspan="8" class="center grey-text">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="section">{{ $records->links() }}</div>
</div></div>

@if($canManage)
@foreach($records as $record)
<div id="roster-edit-{{ $record->id }}" class="modal">
    <form method="POST" action="{{ route('web.school-roster.'.$resource.'.update', $record->id) }}">@csrf @method('PATCH')<input type="hidden" name="_modal" value="roster-edit-{{ $record->id }}">
        <div class="modal-content"><h5>Edit {{ $label }}</h5>
            @include('school-roster._fields', ['record' => $record])
        </div>
        <div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div>
    </form>
</div>
@endforeach

<div id="roster-create" class="modal">
    <form method="POST" action="{{ route('web.school-roster.'.$resource.'.store') }}">@csrf<input type="hidden" name="_modal" value="roster-create">
        <div class="modal-content"><h5>Tambah {{ $label }}</h5>
            @include('school-roster._fields', ['record' => null])
        </div>
        <div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div>
    </form>
</div>
@endif
@endsection

@push('scripts')
<script>
    $(function () {
        $('.js-academic-year').each(function () {
            const yearSelect = this;
            const form = yearSelect.closest('form');
            const termSelect = form ? form.querySelector('.js-academic-term') : null;

            if (!termSelect) return;

            const refreshTerms = function () {
                const yearId = yearSelect.value;

                Array.from(termSelect.options).forEach(function (option) {
                    if (!option.dataset.yearId) return;
                    option.disabled = !yearId || option.dataset.yearId !== yearId;
                    if (option.disabled && option.selected) termSelect.value = '';
                });

                const instance = M.FormSelect.getInstance(termSelect);
                if (instance) instance.destroy();
                M.FormSelect.init(termSelect);
            };

            yearSelect.addEventListener('change', refreshTerms);
            refreshTerms();
        });

        $('.js-enrollment-year').each(function () {
            const yearSelect = this;
            const form = yearSelect.closest('form');
            const classroomSelect = form ? form.querySelector('.js-enrollment-classroom') : null;

            if (!classroomSelect || !Array.from(classroomSelect.options).some(option => option.dataset.yearIds !== undefined)) return;

            const refreshClassrooms = function () {
                const yearId = yearSelect.value;

                Array.from(classroomSelect.options).forEach(function (option) {
                    if (option.dataset.yearIds === undefined) return;
                    const allowedYears = option.dataset.yearIds.split(',');
                    option.disabled = !yearId || !allowedYears.includes(yearId);
                    if (option.disabled && option.selected) classroomSelect.value = '';
                });

                const instance = M.FormSelect.getInstance(classroomSelect);
                if (instance) instance.destroy();
                M.FormSelect.init(classroomSelect);
            };

            yearSelect.addEventListener('change', refreshClassrooms);
            refreshClassrooms();
        });
    });
</script>
@endpush
