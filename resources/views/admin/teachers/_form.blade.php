@php
    $teacher = $teacher ?? null;
@endphp

@isset($teacher)
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start">
        <x-teacher-profile-photo :teacher="$teacher" />
        <label class="flex flex-1 flex-col gap-1 text-sm">
            <span>Profile picture</span>
            <input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" class="ui-input" data-max-kilobytes="2048" data-file-label="profile picture">
            <span class="text-navy/60">Optional. JPG, PNG, or WebP up to 2 MB. Leave empty to keep the current photo.</span>
        </label>
    </div>
@else
    <label class="mb-6 flex flex-col gap-1 text-sm">
        <span>Profile picture</span>
        <input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" class="ui-input" data-max-kilobytes="2048" data-file-label="profile picture">
        <span class="text-navy/60">Optional. JPG, PNG, or WebP up to 2 MB.</span>
    </label>
@endisset

<div class="grid gap-4 md:grid-cols-2">
    <label class="flex flex-col gap-1 text-sm">
        <span>Name(s)</span>
        <input type="text" name="first_names" value="{{ old('first_names', $teacher->first_names ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Surname</span>
        <input type="text" name="surname" value="{{ old('surname', $teacher->surname ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Email</span>
        <input type="email" name="email" value="{{ old('email', $teacher->email ?? '') }}" class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Phone</span>
        <input type="text" name="phone" value="{{ old('phone', $teacher->phone ?? '') }}" class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>ID number</span>
        <input type="text" name="id_number" value="{{ old('id_number', $teacher->id_number ?? '') }}" class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Qualification</span>
        <input type="text" name="qualification" value="{{ old('qualification', $teacher->qualification ?? '') }}" class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>ID document</span>
        <input type="file" name="id_document" accept="application/pdf,image/jpeg,image/png,image/webp" class="ui-input" data-max-kilobytes="10240" data-file-label="ID document">
        <span class="text-navy/60">Optional. PDF, JPG, PNG, or WebP up to 10 MB.</span>
        @if ($teacher && filled($teacher->id_document_path))
            <a href="{{ route('admin.teachers.documents.id', $teacher) }}" class="ui-link">Download current ID document</a>
        @endif
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Qualification document</span>
        <input type="file" name="qualification_document" accept="application/pdf,image/jpeg,image/png,image/webp" class="ui-input" data-max-kilobytes="10240" data-file-label="qualification document">
        <span class="text-navy/60">Optional. PDF, JPG, PNG, or WebP up to 10 MB.</span>
        @if ($teacher && filled($teacher->qualification_document_path))
            <a href="{{ route('admin.teachers.documents.qualification', $teacher) }}" class="ui-link">Download current qualification document</a>
        @endif
    </label>
    <label class="flex items-center gap-2 text-sm md:col-span-2">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $teacher->is_active ?? true))>
        <span>Active</span>
    </label>
</div>
