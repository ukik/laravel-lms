@php($restoreLessonOld = old('_modal') === ($lesson ? 'lesson-edit-'.$lesson->id : 'lesson-create'))
<div class="input-field"><input name="title" value="{{ ($restoreLessonOld ? old('title', $lesson?->title) : $lesson?->title) }}" required maxlength="180"><label class="{{ $lesson ? 'active' : '' }}">Judul Materi</label></div>
<div class="input-field"><input name="slug" value="{{ ($restoreLessonOld ? old('slug', $lesson?->slug) : $lesson?->slug) }}" required maxlength="190"><label class="{{ $lesson ? 'active' : '' }}">Slug</label></div>
<div class="input-field"><select name="type" required>
    @foreach(['VIDEO' => 'Video', 'ARTICLE' => 'Artikel', 'FILE' => 'File', 'LIVE' => 'Live'] as $value => $label)
        <option value="{{ $value }}" @selected(($restoreLessonOld ? old('type', $lesson?->type ?? 'ARTICLE') : ($lesson?->type ?? 'ARTICLE')) === $value)>{{ $label }}</option>
    @endforeach
</select><label>Jenis Materi</label></div>
<div class="input-field"><textarea name="content[body]" class="materialize-textarea">{{ ($restoreLessonOld ? old('content.body', data_get($lesson?->content, 'body')) : data_get($lesson?->content, 'body')) }}</textarea><label class="{{ data_get($lesson?->content, 'body') ? 'active' : '' }}">Konten Artikel / Deskripsi</label></div>
<div class="row">
    <div class="input-field col s12 m6"><select name="video_provider"><option value="">Tidak ada</option>@foreach(['YOUTUBE', 'VIMEO', 'OWN'] as $provider)<option value="{{ $provider }}" @selected(($restoreLessonOld ? old('video_provider', $lesson?->video_provider) : $lesson?->video_provider) === $provider)>{{ $provider }}</option>@endforeach</select><label>Provider Video</label></div>
    <div class="input-field col s12 m6"><input name="video_id" value="{{ ($restoreLessonOld ? old('video_id', $lesson?->video_id) : $lesson?->video_id) }}"><label class="{{ $lesson?->video_id ? 'active' : '' }}">Video ID / URL</label></div>
</div>
<div class="row">
    <div class="input-field col s12 m6"><input type="number" name="duration_seconds" min="0" value="{{ ($restoreLessonOld ? old('duration_seconds', $lesson?->duration_seconds ?? 0) : ($lesson?->duration_seconds ?? 0)) }}"><label class="{{ $lesson ? 'active' : '' }}">Durasi (detik)</label></div>
    <div class="input-field col s12 m6"><input type="number" name="position" min="0" value="{{ ($restoreLessonOld ? old('position', $lesson?->position ?? 0) : ($lesson?->position ?? 0)) }}"><label class="{{ $lesson ? 'active' : '' }}">Urutan</label></div>
</div>
<div class="input-field"><select name="status"><option value="DRAFT" @selected(($restoreLessonOld ? old('status', $lesson?->status ?? 'DRAFT') : ($lesson?->status ?? 'DRAFT')) === 'DRAFT')>DRAFT</option><option value="PUBLISHED" @selected(($restoreLessonOld ? old('status', $lesson?->status) : $lesson?->status) === 'PUBLISHED')>PUBLISHED</option></select><label>Status</label></div>
<input type="hidden" name="is_preview" value="0"><p><label><input type="checkbox" name="is_preview" value="1" @checked(($restoreLessonOld ? old('is_preview', $lesson?->is_preview) : $lesson?->is_preview) == 1)><span>Materi dapat diakses sebagai preview</span></label></p>
