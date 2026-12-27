@php
    $enrolmentItem = $enrolmentItem ?? null;
@endphp

<div class="grid gap-4 md:grid-cols-2">
    <label class="flex flex-col gap-1 text-sm">
        <span>Name</span>
        <input type="text" name="name" value="{{ old('name', $enrolmentItem->name ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Applies to</span>
        <select name="school_class_id" class="ui-input">
            <option value="" @selected((string) old('school_class_id', $enrolmentItem->school_class_id ?? '') === '')>All classes</option>
            @foreach ($schoolClasses as $schoolClass)
                <option value="{{ $schoolClass->id }}" @selected((string) old('school_class_id', $enrolmentItem->school_class_id ?? '') === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="flex flex-col gap-1 text-sm md:col-span-2">
        <span>Description</span>
        <input type="text" name="description" value="{{ old('description', $enrolmentItem->description ?? '') }}" class="ui-input">
    </label>
</div>
