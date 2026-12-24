@extends('layouts.admin')

@section('title', 'Fee schedule')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $feeSchedule->academicYear?->name }} · {{ $feeSchedule->payment_method?->getLabel() }}</h1>
        <div class="flex gap-3">
            <a href="{{ route('admin.fee-schedules.edit', $feeSchedule) }}" class="ui-btn-primary">Edit</a>
            <form method="POST" action="{{ route('admin.fee-schedules.destroy', $feeSchedule) }}" onsubmit="return confirm('Delete this fee schedule? Issued invoices will stay unchanged.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ui-btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <section class="ui-panel">
        <dl class="grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">Class</dt><dd class="mt-1">{{ $feeSchedule->schoolClass?->name ?? 'All classes' }}</dd></div>
            <div><dt class="text-navy/60">Amount</dt><dd class="mt-1">N$ {{ $feeSchedule->amount }}</dd></div>
            <div><dt class="text-navy/60">Due day</dt><dd class="mt-1">{{ $feeSchedule->due_day ?: '-' }}</dd></div>
            <div><dt class="text-navy/60">Status</dt><dd class="mt-1"><x-status-badge :tone="$feeSchedule->is_active ? 'green' : 'slate'">{{ $feeSchedule->is_active ? 'Active' : 'Inactive' }}</x-status-badge></dd></div>
        </dl>
    </section>
@endsection
