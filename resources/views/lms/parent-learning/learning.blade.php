@extends('layouts.app')
@section('title', 'Aktivitas Belajar Anak')
@section('content')
<h4 class="page-title">Aktivitas Belajar Anak</h4>
<div class="card"><div class="card-content"><h5>Kursus</h5><table class="striped responsive-table"><thead><tr><th>Kursus</th><th>Status</th><th>Materi Selesai</th></tr></thead><tbody>
@forelse($courses as $enrollment)
<tr><td>{{ $enrollment->course->title ?? '-' }}</td><td>{{ $enrollment->status }}</td><td>{{ $enrollment->lessonProgress->filter(fn ($progress) => $progress->lesson?->status === 'PUBLISHED' && $progress->completed_at !== null)->count() }} / {{ $enrollment->course->published_lessons_count ?? 0 }}</td></tr>
@empty<tr><td colspan="3">Belum ada data kursus.</td></tr>@endforelse
</tbody></table>{{ $courses->links() }}
<h5 class="section">Hasil Assessment</h5><table class="striped responsive-table"><thead><tr><th>Assessment</th><th>Status</th><th>Nilai</th></tr></thead><tbody>
@forelse($assessmentAttempts as $attempt)<tr><td>{{ $attempt->assessment->title ?? '-' }}</td><td>{{ $attempt->status }}</td><td>{{ $attempt->score ?? '-' }}</td></tr>@empty<tr><td colspan="3">Belum ada hasil assessment.</td></tr>@endforelse
</tbody></table>{{ $assessmentAttempts->links() }}
<h5 class="section">Pengumpulan Tugas</h5><table class="striped responsive-table"><thead><tr><th>Tugas</th><th>Status</th><th>Nilai</th><th>Dikumpulkan</th></tr></thead><tbody>
@forelse($assignmentSubmissions as $submission)<tr><td>{{ $submission->assignment->title ?? '-' }}</td><td>{{ $submission->status }}</td><td>{{ $submission->score ?? '-' }}</td><td>{{ optional($submission->submitted_at)->format('d M Y H:i') }}</td></tr>@empty<tr><td colspan="4">Belum ada pengumpulan tugas.</td></tr>@endforelse
</tbody></table>{{ $assignmentSubmissions->links() }}</div></div>
<a href="{{ route('web.parent-learning.children') }}" class="btn-flat">Kembali</a>
@endsection
