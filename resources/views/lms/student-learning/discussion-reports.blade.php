@extends('layouts.app')
@section('title', 'Laporan Diskusi')
@section('content')
<div class="row">
    <div class="col s12">
        <h4 class="page-title">Laporan Diskusi</h4>
        <p class="grey-text">{{ $courseModel->title }}</p>
        <a href="{{ route('web.student-learning.discussions', $courseModel->id) }}" class="btn-flat"><i class="material-icons left">arrow_back</i>Kembali ke diskusi</a>
    </div>
</div>
@forelse($reports as $report)
<div class="card">
    <div class="card-content">
        <span class="card-title">Laporan #{{ $report->id }} · {{ $report->status }}</span>
        <p><strong>Diskusi:</strong> {{ $report->discussion->title }}</p>
        <p><strong>{{ $report->target_type === 'REPLY' ? 'Balasan yang dilaporkan:' : 'Pertanyaan yang dilaporkan:' }}</strong></p>
        <p style="white-space:pre-line">{{ $report->target_content }}</p>
        <p><strong>Pelapor:</strong> {{ $report->reporter->name }} · <strong>Alasan:</strong> {{ $report->reason }}</p>
        @if($report->details)<p>{{ $report->details }}</p>@endif
        @if($report->reviewer)<p class="grey-text">Ditinjau oleh {{ $report->reviewer->name }} · {{ $report->reviewed_at?->format('d M Y H:i') }}</p>@endif
        @if($report->resolution_note)<p><strong>Catatan:</strong> {{ $report->resolution_note }}</p>@endif
        <form method="POST" action="{{ route('web.student-learning.discussions.reports.review', [$courseModel->id, $report->id]) }}">
            @csrf @method('PATCH')
            <div class="input-field">
                <select name="status" required>
                    @foreach(['REVIEWED' => 'Sedang ditinjau', 'RESOLVED' => 'Selesai ditindaklanjuti', 'REJECTED' => 'Ditolak'] as $value => $label)
                        <option value="{{ $value }}" {{ old('status', $report->status) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <label>Status laporan</label>
            </div>
            <div class="input-field"><textarea name="resolution_note" class="materialize-textarea" maxlength="2000">{{ old('resolution_note', $report->resolution_note) }}</textarea><label>Catatan peninjauan</label></div>
            <button class="btn" type="submit">Simpan peninjauan</button>
        </form>
    </div>
</div>
@empty
<div class="card-panel">Belum ada laporan untuk kursus ini.</div>
@endforelse
{{ $reports->links('vendor.pagination.materialize') }}
@endsection