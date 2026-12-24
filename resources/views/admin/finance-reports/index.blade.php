@extends('layouts.admin')

@section('title', 'Finance reports')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">Finance reports</h1>
        <p class="mt-1 text-sm text-navy/60">Collections, outstanding balances, arrears, and payment methods.</p>
    </div>

    <form method="GET" action="{{ route('admin.finance-reports.index') }}" class="mb-4 grid gap-3 ui-panel md:grid-cols-3">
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
                    <option value="{{ $method->value }}" @selected(request('method') === $method->value)>{{ $method->getLabel() }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex gap-3 md:col-span-3">
            <button type="submit" class="ui-btn-primary">Run report</button>
            <button type="submit" name="export" value="1" class="ui-btn-secondary">Download CSV</button>
        </div>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    @foreach (($rows->first() ? array_keys($rows->first()) : ['No records']) as $heading)
                        <th class="px-4 py-3 font-medium">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        @foreach ($row as $value)
                            <td class="px-4 py-3">{{ $value }}</td>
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
@endsection
