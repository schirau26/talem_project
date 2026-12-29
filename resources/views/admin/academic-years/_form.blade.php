@php
    $academicYear = $academicYear ?? null;
@endphp

<div class="grid gap-4 md:grid-cols-2">
    <label class="flex flex-col gap-1 text-sm">
        <span>Name</span>
        <input type="text" name="name" value="{{ old('name', $academicYear->name ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Starts on</span>
        <input type="date" name="starts_on" value="{{ old('starts_on', $academicYear?->starts_on?->toDateString() ?? '') }}" class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Ends on</span>
        <input type="date" name="ends_on" value="{{ old('ends_on', $academicYear?->ends_on?->toDateString() ?? '') }}" class="ui-input">
    </label>
    <label class="flex items-center gap-2 text-sm md:col-span-2">
        <input type="hidden" name="is_current" value="0">
        <input type="checkbox" name="is_current" value="1" @checked(old('is_current', $academicYear->is_current ?? false))>
        <span>Current academic year</span>
    </label>
</div>
