@php
    $termDate = $termDate ?? null;
@endphp

<div class="grid gap-4 md:grid-cols-2">
    <label class="flex flex-col gap-1 text-sm">
        <span>Academic year</span>
        <select name="academic_year_id" required class="ui-input">
            <option value="">Select academic year</option>
            @foreach ($academicYears as $academicYear)
                <option value="{{ $academicYear->id }}" @selected((string) old('academic_year_id', $termDate->academic_year_id ?? '') === (string) $academicYear->id)>{{ $academicYear->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Name</span>
        <input type="text" name="name" value="{{ old('name', $termDate->name ?? '') }}" required class="ui-input" placeholder="Term 1">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Starts on</span>
        <input type="date" name="starts_on" value="{{ old('starts_on', $termDate?->starts_on?->toDateString() ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Ends on</span>
        <input type="date" name="ends_on" value="{{ old('ends_on', $termDate?->ends_on?->toDateString() ?? '') }}" required class="ui-input">
    </label>
</div>
