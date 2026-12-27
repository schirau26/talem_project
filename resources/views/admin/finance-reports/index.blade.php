@extends('layouts.admin')

@section('title', 'Finance reports')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">Finance reports</h1>
        <p class="mt-1 text-sm text-navy/60">Collections, outstanding balances, arrears, and payment methods.</p>
    </div>

    <form method="GET" action="{{ route('admin.finance-reports.index') }}" class="mb-4 grid gap-3 ui-panel md:grid-cols-4">
        <label class="flex flex-col gap-1 text-sm">
            <span>Report</span>
            <select name="report" class="ui-input">
                <option value="collections" @selected($report === 'collections')>Collections</option>
                <option value="outstanding" @selected($report === 'outstanding')>Outstanding balances</option>
                <option value="arrears" @selected($report === 'arrears')>Arrears</option>
                <option value="income" @selected($report === 'income')>Income by class and year</option>
                <option value="methods" @selected($report === 'methods')>Payment methods</option>
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Academic year</span>
            <select name="academic_year_id" class="ui-input">
                <option value="">All years</option>
                @foreach ($academicYears as $academicYear)
                    <option value="{{ $academicYear->id }}" @selected((string) request('academic_year_id') === (string) $academicYear->id)>{{ $academicYear->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Class</span>
            <select name="school_class_id" class="ui-input">
                <option value="">All classes</option>
                @foreach ($schoolClasses as $schoolClass)
                    <option value="{{ $schoolClass->id }}" @selected((string) request('school_class_id') === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Learner</span>
            <select name="learner_id" class="ui-input">
                <option value="">All learners</option>
                @foreach ($learners as $learner)
                    <option value="{{ $learner->id }}" @selected((string) request('learner_id') === (string) $learner->id)>{{ $learner->filterLabel() }}</option>
                @endforeach
            </select>
        </label>
        <x-student-number-filter />
        <label class="flex flex-col gap-1 text-sm">
            <span>From</span>
            <input type="date" name="from" value="{{ request('from') }}" class="ui-input">
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>To</span>
            <input type="date" name="to" value="{{ request('to') }}" class="ui-input">
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Method</span>
            <select name="method" class="ui-input">
                <option value="">All methods</option>
                @foreach ($methods as $method)
                    <option value="{{ $method->id }}" @selected((string) request('method') === (string) $method->id)>{{ $method->getLabel() }}</option>
                @endforeach
            </select>
        </label>
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <div class="flex flex-wrap gap-3 md:col-span-4">
            <button type="submit" class="ui-btn-primary">Run report</button>
            <button type="submit" name="export" value="1" class="ui-btn-secondary">Download CSV</button>
            <a href="{{ route('admin.finance-reports.index', ['report' => $report]) }}" class="ui-btn-secondary">Clear filters</a>
        </div>
    </form>

    @php
        $headings = $rows->first() ? array_values(array_diff(array_keys($rows->first()), ['_href'])) : [];
    @endphp

    @if ($headings !== [])
        <div class="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-metric-card
                label="Records"
                :value="$recordCount"
                hint="Rows in this report"
                icon="document"
            />

            @foreach ($headings as $heading)
                @isset($totals[$heading])
                    <x-metric-card
                        :label="'Total '.$heading"
                        :value="'N$ '.$totals[$heading]"
                        :hint="'Sum of the '.$heading.' column'"
                        icon="banknotes"
                        tone="red"
                    />
                @endisset
            @endforeach
        </div>
    @endif

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    @forelse ($headings as $heading)
                        <x-table-sort-header route-name="admin.finance-reports.index" :column="$heading" :label="$heading" :sort="$sort" :direction="$direction" />
                    @empty
                        <th class="px-4 py-3 font-medium">No records</th>
                    @endforelse
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr
                        @if (! empty($row['_href']))
                            data-row-href="{{ $row['_href'] }}"
                            tabindex="0"
                            aria-label="Open this report row"
                        @endif
                    >
                        @foreach ($headings as $heading)
                            <td class="px-4 py-3">{{ $row[$heading] ?? '' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-8 text-center text-navy/60">No records found for this report.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $rows->links() }}</div>
@endsection
