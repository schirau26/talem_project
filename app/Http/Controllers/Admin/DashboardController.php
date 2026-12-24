<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\User;
use App\Support\LearnerAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $collectedThisMonth = Payment::query()
            ->where('status', PaymentStatus::Recorded)
            ->whereYear('paid_on', now()->year)
            ->whereMonth('paid_on', now()->month)
            ->get()
            ->reduce(
                fn (string $carry, Payment $payment): string => LearnerAccount::add($carry, (string) $payment->amount),
                '0.00',
            );

        $totalArrears = Invoice::query()
            ->with(['allocations.payment'])
            ->whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::Partial])
            ->whereDate('due_on', '<', today())
            ->get()
            ->reduce(
                fn (string $carry, Invoice $invoice): string => LearnerAccount::add($carry, $invoice->amount_due),
                '0.00',
            );

        $incompleteSchoolListCount = Application::query()
            ->where('status', ApplicationStatus::Enrolled)
            ->where(function (Builder $query): void {
                $query->whereDoesntHave('learnerEnrolmentItems')
                    ->orWhereHas('learnerEnrolmentItems', fn (Builder $query) => $query->outstanding());
            })
            ->count();

        $overdueLearnerCount = Learner::query()
            ->whereHas('invoices', function (Builder $query): void {
                $query->whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::Partial])
                    ->whereDate('due_on', '<', today());
            })
            ->count();

        return view('admin.dashboard', [
            'applicationCount' => Application::query()->count(),
            'enrolledCount' => Application::query()->where('status', ApplicationStatus::Enrolled)->count(),
            'learnerCount' => Learner::query()->count(),
            'userCount' => User::query()->count(),
            'collectedThisMonth' => $collectedThisMonth,
            'totalArrears' => $totalArrears,
            'draftApplicationCount' => Application::query()->where('status', ApplicationStatus::Draft)->count(),
            'submittedApplicationCount' => Application::query()->where('status', ApplicationStatus::Submitted)->count(),
            'acceptedApplicationCount' => Application::query()->where('status', ApplicationStatus::Accepted)->count(),
            'incompleteSchoolListCount' => $incompleteSchoolListCount,
            'openInvoiceCount' => Invoice::query()->open()->count(),
            'overdueLearnerCount' => $overdueLearnerCount,
            'paymentsThisMonthCount' => Payment::query()
                ->where('status', PaymentStatus::Recorded)
                ->whereYear('paid_on', now()->year)
                ->whereMonth('paid_on', now()->month)
                ->count(),
            'recentApplications' => Application::query()
                ->with(['learner', 'schoolClass'])
                ->latest()
                ->limit(5)
                ->get(),
            'recentPayments' => Payment::query()
                ->with('learner')
                ->latest('paid_on')
                ->limit(5)
                ->get(),
        ]);
    }
}
