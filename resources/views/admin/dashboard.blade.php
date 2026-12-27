@extends('layouts.admin')

@section('title', 'Dashboard')
@section('hideHero', 'true')

@section('content')
    <x-slider class="mb-6" :slides="[
        [
            'image' => 'images/heroes/dashboard.jpg',
            'eyebrow' => 'School overview',
            'title' => 'Today at '.$siteName,
            'text' => 'Admission records, enrolment lists, and fee collections in one staff dashboard.',
        ],
        [
            'image' => 'images/heroes/admissions.jpg',
            'eyebrow' => 'Admissions',
            'title' => $applicationCount.' applications on file',
            'text' => $enrolledCount.' enrolled learners · '.$learnerCount.' learner records.',
        ],
        [
            'image' => 'images/heroes/finance.jpg',
            'eyebrow' => 'Finance',
            'title' => 'N$ '.$collectedThisMonth.' collected this month',
            'text' => 'Total arrears currently stand at N$ '.$totalArrears.'.',
        ],
    ]" />

    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">Dashboard</h1>
        <p class="mt-1 text-sm text-navy/60">Admission records, staff accounts, and fee collections.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-metric-card label="Applications" :value="$applicationCount" hint="Admission forms captured" icon="document" />
        <x-metric-card label="Enrolled learners" :value="$enrolledCount" hint="Saved applications" icon="academic" />
        <x-metric-card label="Learners" :value="$learnerCount" hint="Learner records on file" icon="users" />
        <x-metric-card label="Users" :value="$userCount" hint="Accounts that can sign in" icon="user" tone="soft" />
        <x-metric-card label="Collected this month" :value="'N$ '.$collectedThisMonth" hint="Recorded cash, EFT, and card payments" icon="banknotes" tone="red" />
        <x-metric-card label="Total arrears" :value="'N$ '.$totalArrears" hint="Overdue unpaid invoice amounts" icon="exclaim" tone="red" />
        <x-metric-card label="Incomplete school lists" :value="$incompleteSchoolListCount" hint="Children still missing toiletries" icon="bag" />
        <x-metric-card label="Open invoices" :value="$openInvoiceCount" hint="Unpaid or partial bills" icon="receipt" />
        <x-metric-card label="Learners with arrears" :value="$overdueLearnerCount" hint="Children with overdue unpaid invoices" icon="exclaim" />
        <x-metric-card label="Payments this month" :value="$paymentsThisMonthCount" hint="Recorded payments received this month" icon="credit-card" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="ui-table-wrap">
            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                <h2 class="font-display text-lg font-bold">Recent applications</h2>
                <a href="{{ route('admin.applications.index') }}" class="ui-link text-sm">View all</a>
            </div>
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Number</th>
                        <th>Learner</th>
                        <th>Class</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentApplications as $application)
                        <tr
                            data-row-href="{{ route('admin.applications.show', $application) }}"
                            tabindex="0"
                            aria-label="Open {{ $application->application_number }}"
                        >
                            <td><a href="{{ route('admin.applications.show', $application) }}" class="ui-link">{{ $application->application_number }}</a></td>
                            <td>{{ $application->learner?->filterLabel() }}</td>
                            <td>{{ $application->schoolClass?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-8 text-center text-navy/55">No applications captured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="ui-table-wrap">
            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                <h2 class="font-display text-lg font-bold">Recent payments</h2>
                <a href="{{ route('admin.payments.index') }}" class="ui-link text-sm">View all</a>
            </div>
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Learner</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentPayments as $payment)
                        <tr
                            data-row-href="{{ route('admin.payments.show', $payment) }}"
                            tabindex="0"
                            aria-label="Open payment from {{ $payment->paid_on?->format('M j, Y') }}"
                        >
                            <td><a href="{{ route('admin.payments.show', $payment) }}" class="ui-link">{{ $payment->paid_on?->format('M j, Y') }}</a></td>
                            <td>{{ $payment->learner?->filterLabel() }}</td>
                            <td>N$ {{ $payment->amount }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-8 text-center text-navy/55">No payments recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
@endsection
