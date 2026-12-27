@extends('layouts.admin')

@section('title', 'School Overview')

@section('content')
    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">School Overview</h1>
            <p class="mt-1 text-sm text-navy/60">Billed, collected, owed, and remaining-year figures through {{ $asOf->format('M j, Y') }}.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.invoices.index') }}" class="ui-btn-secondary">Invoices</a>
            <a href="{{ route('admin.payments.index') }}" class="ui-btn-secondary">Payments</a>
            <a href="{{ route('admin.finance-reports.index') }}" class="ui-btn-secondary">Reports</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.outstanding.index') }}" class="mb-6 grid gap-3 ui-panel md:grid-cols-4">
        <label class="flex flex-col gap-1 text-sm">
            <span>Month</span>
            <input type="month" name="month" value="{{ $month }}" class="ui-input">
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
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <div class="flex flex-wrap gap-3 md:col-span-4">
            <button type="submit" class="ui-btn-primary">Show overview</button>
            <button type="submit" name="export" value="1" class="ui-btn-secondary">Download CSV</button>
            <a href="{{ route('admin.outstanding.index') }}" class="ui-btn-secondary">Clear filters</a>
        </div>
    </form>

    <h2 class="mb-3 font-display text-lg font-bold">Whole school</h2>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-metric-card :label="'Generated so far ('.$monthLabel.')'" :value="'N$ '.$school['generated']" hint="Bills whose period has already started" icon="receipt" />
        <x-metric-card :label="'Collected so far ('.$monthLabel.')'" :value="'N$ '.$school['collected']" hint="Payments applied to those bills" icon="banknotes" />
        <x-metric-card :label="'Outstanding ('.$monthLabel.')'" :value="'N$ '.$school['outstanding']" hint="Generated minus collected" icon="exclaim" tone="red" />
        <x-metric-card :label="'Collection rate ('.$monthLabel.')'" :value="$school['collection_rate'].'%'" hint="Share of started bills already collected" icon="chart" />
        <x-metric-card :label="'Outstanding learners ('.$monthLabel.')'" :value="$school['outstanding_learners']" hint="Learners who still owe on started bills" icon="users" />
        <x-metric-card :label="'Overdue ('.$monthLabel.')'" :value="'N$ '.$school['overdue']" hint="Still due after the invoice due date" icon="exclaim" tone="red" />
        <x-metric-card :label="'Learners with arrears ('.$monthLabel.')'" :value="$school['learners_with_arrears']" hint="Children with overdue unpaid invoices" icon="users" tone="red" />
    </div>

    <h2 class="mt-8 mb-3 font-display text-lg font-bold">This month</h2>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-metric-card :label="'Expected this month ('.$monthLabel.')'" :value="'N$ '.$thisMonth['expected']" hint="Invoices whose period overlaps the selected month" icon="calendar" />
        <x-metric-card :label="'Collected on bills ('.$monthLabel.')'" :value="'N$ '.$thisMonth['collected_on_bills']" hint="Allocations applied to those monthly bills" icon="banknotes" />
        <x-metric-card :label="'Still due this month ('.$monthLabel.')'" :value="'N$ '.$thisMonth['still_due']" hint="Amount still owed on those monthly bills" icon="exclaim" tone="red" />
        <x-metric-card :label="'Cash received this month ('.$monthLabel.')'" :value="'N$ '.$thisMonth['cash_received']" hint="Recorded payments with a paid-on date in this month" icon="credit-card" />
    </div>

    <h2 class="mt-8 mb-3 font-display text-lg font-bold">Risk and mix</h2>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-metric-card :label="'Unpaid invoices ('.$monthLabel.')'" :value="$risk['unpaid']" hint="Started bills with no payment yet" icon="receipt" tone="red" />
        <x-metric-card :label="'Partial invoices ('.$monthLabel.')'" :value="$risk['partial']" hint="Started bills paid in part" icon="receipt" />
        <x-metric-card :label="'Paid invoices ('.$monthLabel.')'" :value="$risk['paid']" hint="Started bills fully collected" icon="check" />
        <x-metric-card :label="'1-30 days overdue ('.$monthLabel.')'" :value="'N$ '.$risk['ageing']['days_1_30']" hint="Overdue amount 1 to 30 days after the due date" icon="exclaim" />
        <x-metric-card :label="'31-60 days overdue ('.$monthLabel.')'" :value="'N$ '.$risk['ageing']['days_31_60']" hint="Overdue amount 31 to 60 days after the due date" icon="exclaim" />
        <x-metric-card :label="'61-90 days overdue ('.$monthLabel.')'" :value="'N$ '.$risk['ageing']['days_61_90']" hint="Overdue amount 61 to 90 days after the due date" icon="exclaim" />
        <x-metric-card :label="'90+ days overdue ('.$monthLabel.')'" :value="'N$ '.$risk['ageing']['days_90_plus']" hint="Overdue amount more than 90 days after the due date" icon="exclaim" tone="red" />
        @foreach ($mix['methods'] ?? [] as $methodMix)
            <x-metric-card :label="$methodMix['name'].' this month ('.$monthLabel.')'" :value="'N$ '.$methodMix['amount']" :hint="'Recorded '.$methodMix['name'].' payments in the selected month'" icon="banknotes" />
        @endforeach
        <x-metric-card :label="'Monthly instalments ('.$monthLabel.')'" :value="'N$ '.$mix['monthly']" hint="Started bills on monthly agreements" icon="calendar" tone="soft" />
        <x-metric-card :label="'Full-term agreements ('.$monthLabel.')'" :value="'N$ '.$mix['full_term']" hint="Started bills on full-term agreements" icon="calendar" tone="soft" />
    </div>

    @if ($classSummary)
        <h2 class="mt-8 mb-3 font-display text-lg font-bold">Selected class</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-metric-card :label="'Generated so far ('.$monthLabel.')'" :value="'N$ '.$classSummary['generated']" icon="receipt" />
            <x-metric-card :label="'Collected so far ('.$monthLabel.')'" :value="'N$ '.$classSummary['collected']" icon="banknotes" />
            <x-metric-card :label="'Outstanding ('.$monthLabel.')'" :value="'N$ '.$classSummary['outstanding']" icon="exclaim" tone="red" />
            <x-metric-card :label="'Collection rate ('.$monthLabel.')'" :value="$classSummary['collection_rate'].'%'" icon="chart" />
            <x-metric-card :label="'Outstanding learners ('.$monthLabel.')'" :value="$classSummary['outstanding_learners']" icon="users" />
            <x-metric-card :label="'Overdue ('.$monthLabel.')'" :value="'N$ '.$classSummary['overdue']" icon="exclaim" tone="red" />
        </div>
    @endif

    @foreach ($learnerSummaries as $learnerSummary)
        <section class="mt-8 ui-panel">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-display text-lg font-bold">{{ $learnerSummary['learner_name'] }}</h2>
                    <p class="mt-1 text-sm text-navy/60">Bills for this learner through the selected month.</p>
                </div>
                <div class="flex gap-3">
                    <a href="{{ route('admin.learners.show', $learnerSummary['learner_id']) }}" class="ui-btn-secondary">Open learner</a>
                    <a href="{{ route('admin.payments.create', ['learner_id' => $learnerSummary['learner_id']]) }}" class="ui-btn-primary">Record payment</a>
                </div>
            </div>
            <dl class="mt-4 grid gap-4 text-sm md:grid-cols-4">
                <div><dt class="text-navy/60">Generated so far</dt><dd class="mt-1">N$ {{ $learnerSummary['generated'] }}</dd></div>
                <div><dt class="text-navy/60">Collected so far</dt><dd class="mt-1">N$ {{ $learnerSummary['collected'] }}</dd></div>
                <div><dt class="text-navy/60">Outstanding</dt><dd class="mt-1">N$ {{ $learnerSummary['outstanding'] }}</dd></div>
                <div><dt class="text-navy/60">Overdue</dt><dd class="mt-1">N$ {{ $learnerSummary['overdue'] }}</dd></div>
            </dl>
        </section>
    @endforeach

    <h2 class="mt-8 mb-3 font-display text-lg font-bold">Trends</h2>
    <div class="grid gap-4 xl:grid-cols-2">
        <section class="ui-panel">
            <h3 class="font-display text-base font-bold">Billed vs collected by month</h3>
            <div class="mt-4 h-64">
                <canvas id="chart-billed-collected" aria-label="Billed versus collected by month"></canvas>
            </div>
        </section>
        <section class="ui-panel">
            <h3 class="font-display text-base font-bold">Collection rate by month</h3>
            <div class="mt-4 h-64">
                <canvas id="chart-collection-rate" aria-label="Collection rate by month"></canvas>
            </div>
        </section>
        <section class="ui-panel">
            <h3 class="font-display text-base font-bold">Outstanding by class</h3>
            <div class="mt-4 h-64">
                <canvas id="chart-outstanding-class" aria-label="Outstanding by class"></canvas>
            </div>
        </section>
        <section class="ui-panel">
            <h3 class="font-display text-base font-bold">Payment methods</h3>
            <div class="mt-4 h-64">
                <canvas id="chart-payment-methods" aria-label="Payment methods this month"></canvas>
            </div>
        </section>
        <section class="ui-panel">
            <h3 class="font-display text-base font-bold">Arrears ageing</h3>
            <div class="mt-4 h-64">
                <canvas id="chart-arrears-ageing" aria-label="Arrears ageing"></canvas>
            </div>
        </section>
        <section class="ui-panel">
            <h3 class="font-display text-base font-bold">Invoice status</h3>
            <div class="mt-4 h-64">
                <canvas id="chart-invoice-status" aria-label="Invoice status"></canvas>
            </div>
        </section>
    </div>

    <h2 class="mt-8 mb-3 font-display text-lg font-bold">Remaining-year forecast</h2>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-metric-card :label="'Future billed ('.$monthLabel.')'" :value="'N$ '.$forecast['future_billed']" hint="Invoices already created whose period starts after the as-of date" icon="calendar" />
        <x-metric-card :label="'Remaining expected ('.$monthLabel.')'" :value="'N$ '.$forecast['remaining_expected']" hint="Current outstanding plus future billed" icon="receipt" />
        <x-metric-card :label="'Year-end cash estimate ('.$monthLabel.')'" :value="'N$ '.$forecast['year_end_cash_estimate']" hint="Collected plus remaining expected at the current collection rate" icon="banknotes" />
        <x-metric-card :label="'Run-rate guide ('.$monthLabel.')'" :value="'N$ '.$forecast['run_rate_guide']" hint="Estimate from average recorded collections over the last 3 months" icon="chart" tone="soft" />
    </div>

    <h2 class="mt-8 mb-3 font-display text-lg font-bold">Class breakdown</h2>
    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.outstanding.index" column="class_name" label="Class" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.outstanding.index" column="generated" label="Generated" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.outstanding.index" column="collected" label="Collected" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.outstanding.index" column="outstanding" label="Outstanding" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.outstanding.index" column="collection_rate" label="Collection rate" :sort="$sort" :direction="$direction" />
                </tr>
            </thead>
            <tbody>
                @forelse ($classBreakdown as $classRow)
                    <tr
                        @if ($classRow['school_class_id'])
                            data-row-href="{{ route('admin.outstanding.index', array_merge(request()->except(['page', 'school_class_id']), ['school_class_id' => $classRow['school_class_id']])) }}"
                            tabindex="0"
                            aria-label="Show overview for {{ $classRow['class_name'] }}"
                        @endif
                    >
                        <td class="px-4 py-3">{{ $classRow['class_name'] }}</td>
                        <td class="px-4 py-3">N$ {{ $classRow['generated'] }}</td>
                        <td class="px-4 py-3">N$ {{ $classRow['collected'] }}</td>
                        <td class="px-4 py-3">N$ {{ $classRow['outstanding'] }}</td>
                        <td class="px-4 py-3">{{ $classRow['collection_rate'] }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-navy/60">No started invoices found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
    <script>
        window.schoolOverviewCharts = {!! $chartData !!};
    </script>
@endpush
