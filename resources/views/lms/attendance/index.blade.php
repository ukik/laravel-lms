@extends('layouts.app')
@section('title', 'Attendance')
@php($canManageAttendance = auth()->user()->hasOrganizationPermission(request()->attributes->get('activeOrganization')->id, 'lms.attendance.manage'))
@section('content')
@php($oldAttendanceModal = old('_modal'))
<div class="container"><h4>Attendance</h4>
@if($canManageAttendance)
<div class="card"><div class="card-content"><span class="card-title">Create attendance session</span><form method="POST" action="{{ route('web.attendance.store') }}">@csrf<input type="hidden" name="_modal" value="attendance-create">
<div class="row"><div class="input-field col s12 m4"><select name="classroom_id" class="js-attendance-classroom" required><option value="" disabled {{ ($oldAttendanceModal === 'attendance-create' ? old('classroom_id') : null) ? '' : 'selected' }}>Select classroom</option>@foreach($classrooms as $classroom)<option value="{{ $classroom->id }}" @if($isTeacher) data-year-ids="{{ implode(',', $teacherClassroomYears[$classroom->id] ?? []) }}" @endif @selected(old('classroom_id') == $classroom->id)>{{ $classroom->name }} ({{ $classroom->code }})</option>@endforeach</select><label>Classroom</label></div><div class="input-field col s12 m4"><select name="academic_year_id" class="js-attendance-year" @if($isTeacher) required @endif><option value="" {{ ($oldAttendanceModal === 'attendance-create' ? old('academic_year_id') : null) ? '' : 'selected' }}>No academic year</option>@foreach($years as $year)<option value="{{ $year->id }}" @selected(old('academic_year_id') == $year->id)>{{ $year->name }}</option>@endforeach</select><label>Academic year</label></div><div class="input-field col s12 m4"><input type="date" name="attendance_date" value="{{ ($oldAttendanceModal === 'attendance-create' ? old('attendance_date', today()->format('Y-m-d')) : today()->format('Y-m-d')) }}" required><label class="active">Date</label></div></div>
<div class="input-field"><input name="title" id="title" value="{{ ($oldAttendanceModal === 'attendance-create' ? old('title') : '') }}" maxlength="160" required><label for="title">Session title</label></div><button class="btn">Create session</button></form></div></div>
@endif
<table class="striped responsive-table js-datatable"><thead><tr><th>Date</th><th>Title</th><th>Classroom</th><th>Records</th><th class="no-sort">Actions</th></tr></thead><tbody>
@forelse($sessions as $item)
<tr><td>{{ $item->attendance_date->format('d M Y') }}</td><td>{{ $item->title }}</td><td>{{ $item->classroom->name }}</td><td>{{ $item->records_count }}</td><td><a class="btn-small" href="{{ route('web.attendance.show',$item->id) }}">Manage</a>
@if($canManageAttendance)<a class="btn-flat blue-text modal-trigger" href="#attendance-edit-{{ $item->id }}">Edit</a><form method="POST" action="{{ route('web.attendance.destroy', $item->id) }}" class="inline-form" onsubmit="return confirm('Hapus sesi dan seluruh catatan absensinya?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus</button></form>@endif
</td></tr>
@empty<tr><td colspan="5">No attendance sessions.</td></tr>@endforelse
</tbody></table>
<div class="section">{{ $sessions->links() }}</div>
@if($canManageAttendance)
@foreach($sessions as $item)
<div id="attendance-edit-{{ $item->id }}" class="modal"><form method="POST" action="{{ route('web.attendance.update', $item->id) }}">@csrf @method('PATCH')<input type="hidden" name="_modal" value="attendance-edit-{{ $item->id }}">
<div class="modal-content"><h5>Edit sesi absensi</h5><div class="input-field"><input name="title" value="{{ ($oldAttendanceModal === 'attendance-edit-'.$item->id ? old('title', $item->title) : $item->title) }}" maxlength="160" required><label class="active">Judul sesi</label></div><div class="input-field"><input type="date" name="attendance_date" value="{{ ($oldAttendanceModal === 'attendance-edit-'.$item->id ? old('attendance_date', $item->attendance_date->format('Y-m-d')) : $item->attendance_date->format('Y-m-d')) }}" required><label class="active">Tanggal</label></div></div>
<div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div></form></div>
@endforeach
@endif
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        const yearSelect = document.querySelector('.js-attendance-year');
        const classroomSelect = document.querySelector('.js-attendance-classroom');

        if (!yearSelect || !classroomSelect || !Array.from(classroomSelect.options).some(option => option.dataset.yearIds !== undefined)) return;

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
</script>
@endpush