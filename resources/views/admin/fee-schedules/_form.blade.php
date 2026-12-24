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
        <span>Class</span>
        <select name="school_class_id" class="ui-input">
            <option value="">All classes</option>
            @foreach ($schoolClasses as $schoolClass)
                <option value="{{ $schoolClass->id }}" @selected((string) old('school_class_id', $feeSchedule->school_class_id ?? '') === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Payment method</span>
        <select name="payment_method" required class="ui-input">
            @foreach ($paymentMethods as $paymentMethod)
                <option value="{{ $paymentMethod->value }}" @selected(old('payment_method', $feeSchedule->payment_method?->value ?? 'monthly') === $paymentMethod->value)>{{ $paymentMethod->getLabel() }}</option>
            @endforeach
        </select>
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Amount</span>
        <input type="number" step="0.01" min="0" name="amount" value="{{ old('amount', $feeSchedule->amount ?? '500.00') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Due day</span>
        <input type="number" min="1" max="28" name="due_day" value="{{ old('due_day', $feeSchedule->due_day ?? '') }}" class="ui-input">
    </label>
    <label class="flex items-center gap-2 text-sm md:mt-6">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $feeSchedule->is_active ?? true))>
        <span>Active</span>
    </label>
</div>
