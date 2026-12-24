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
            'text' => $enrolledCount.' marked as enrolled · '.$learnerCount.' learner records.',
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
        <x-metric-card label="Enrolled learners" :value="$enrolledCount" hint="Applications marked as enrolled" icon="academic" />
        <x-metric-card label="Learners" :value="$learnerCount" hint="Learner records on file" icon="users" />
        <x-metric-card label="Users" :value="$userCount" hint="Accounts that can sign in" icon="user" tone="soft" />
        <x-metric-card label="Collected this month" :value="'N$ '.$collectedThisMonth" hint="Recorded cash, EFT, and card payments" icon="banknotes" tone="red" />
        <x-metric-card label="Total arrears" :value="'N$ '.$totalArrears" hint="Overdue unpaid invoice amounts" icon="exclaim" tone="red" />
        <x-metric-card label="Waiting applications" :value="$draftApplicationCount + $submittedApplicationCount + $acceptedApplicationCount" hint="Draft, submitted, and accepted forms" icon="clipboard" />
        <x-metric-card label="Incomplete school lists" :value="$incompleteSchoolListCount" hint="Enrolled children still missing list items" icon="bag" />
        <x-metric-card label="Open invoices" :value="$openInvoiceCount" hint="Unpaid or partial bills" icon="receipt" />
        <x-metric-card label="Learners with arrears" :value="$overdueLearnerCount" hint="Children with overdue unpaid invoices" icon="exclaim" />
        <x-metric-card label="Payments this month" :value="$paymentsThisMonthCount" hint="Recorded payments received this month" icon="credit-card" />
    </div>

    <section class="ui-panel mt-6">
        <h2 class="font-display text-lg font-bold">Applications waiting</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl bg-navy/5 p-4">
                <p class="text-sm text-navy/60">Draft</p>
                <p class="mt-1 font-display text-2xl font-bold">{{ $draftApplicationCount }}</p>
            </div>
            <div class="rounded-xl bg-navy/5 p-4">
                <p class="text-sm text-navy/60">Submitted</p>
                <p class="mt-1 font-display text-2xl font-bold">{{ $submittedApplicationCount }}</p>
            </div>
            <div class="rounded-xl bg-brand-red/10 p-4">
                <p class="text-sm text-navy/60">Accepted</p>
                <p class="mt-1 font-display text-2xl font-bold">{{ $acceptedApplicationCount }}</p>
            </div>
        </div>
    </section>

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
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentApplications as $application)
                        <tr>
                            <td><a href="{{ route('admin.applications.show', $application) }}" class="ui-link">{{ $application->application_number }}</a></td>
                            <td>{{ $application->learner?->full_name }}</td>
                            <td><x-status-badge :tone="$application->status?->badgeTone() ?? 'navy'">{{ $application->status?->getLabel() }}</x-status-badge></td>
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
                        <tr>
                            <td><a href="{{ route('admin.payments.show', $payment) }}" class="ui-link">{{ $payment->paid_on?->format('M j, Y') }}</a></td>
                            <td>{{ $payment->learner?->full_name }}</td>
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
