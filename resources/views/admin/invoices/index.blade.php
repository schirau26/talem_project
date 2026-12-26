@extends('layouts.admin')

@section('title', 'Invoices')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">Invoices</h1>
        <p class="mt-1 text-sm text-navy/60">Bills created when a learner is enrolled.</p>
    </div>

    <form method="GET" action="{{ route('admin.invoices.index') }}" class="mb-4 grid gap-3 ui-panel md:grid-cols-4">
        <select name="learner_id" class="ui-input">
            <option value="">All learners</option>
            @foreach ($learners as $learner)
                <option value="{{ $learner->id }}" @selected((string) request('learner_id') === (string) $learner->id)>{{ $learner->full_name }}</option>
            @endforeach
        </select>
        <select name="academic_year_id" class="ui-input">
            <option value="">All years</option>
            @foreach ($academicYears as $academicYear)
                <option value="{{ $academicYear->id }}" @selected((string) request('academic_year_id') === (string) $academicYear->id)>{{ $academicYear->name }}</option>
            @endforeach
        </select>
        <select name="school_class_id" class="ui-input">
            <option value="">All classes</option>
            @foreach ($schoolClasses as $schoolClass)
                <option value="{{ $schoolClass->id }}" @selected((string) request('school_class_id') === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
            @endforeach
        </select>
        <select name="status" class="ui-input">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->getLabel() }}</option>
            @endforeach
        </select>
        <button type="submit" class="ui-btn-secondary md:col-span-4 md:w-fit">Filter</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Learner</th>
                    <th class="px-4 py-3 font-medium">Description</th>
                    <th class="px-4 py-3 font-medium">Due</th>
                    <th class="px-4 py-3 font-medium">Amount</th>
                    <th class="px-4 py-3 font-medium">Due amount</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.invoices.show', $invoice) }}" class="ui-link">{{ $invoice->learner?->full_name }}</a></td>
                        <td class="px-4 py-3">{{ $invoice->description }}</td>
                        <td class="px-4 py-3">{{ $invoice->due_on?->format('M j, Y') }}</td>
                        <td class="px-4 py-3">N$ {{ $invoice->amount }}</td>
                        <td class="px-4 py-3">N$ {{ $invoice->amount_due }}</td>
                        <td class="px-4 py-3">
                            <x-status-badge :tone="$invoice->isOverdue() ? 'red' : ($invoice->status?->badgeTone() ?? 'navy')">
                                {{ $invoice->status?->getLabel() }}{{ $invoice->isOverdue() ? ' · Overdue' : '' }}
                            </x-status-badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-navy/60">No invoices found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $invoices->links() }}</div>
@endsection
