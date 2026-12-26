@php
    $feeSchedule = $feeSchedule ?? null;
@endphp

<div class="grid gap-4 md:grid-cols-2">
    <label class="flex flex-col gap-1 text-sm">
        <span>Academic year</span>
        <select name="academic_year_id" required class="ui-input">
            <option value="">Select a year</option>
            @foreach ($academicYears as $academicYear)
                <option value="{{ $academicYear->id }}" @selected((string) old('academic_year_id', $feeSchedule->academic_year_id ?? '') === (string) $academicYear->id)>{{ $academicYear->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Due day</span>
        <input type="number" min="1" max="28" name="due_day" value="{{ old('due_day', $feeSchedule->due_day ?? '5') }}" required class="ui-input">
    </label>
</div>
