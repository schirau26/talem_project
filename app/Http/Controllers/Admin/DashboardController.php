<?php

namespace App\Http\Controllers\Admin;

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
            ->active()
            ->where('status', PaymentStatus::Recorded)
            ->whereYear('paid_on', now()->year)
            ->whereMonth('paid_on', now()->month)
            ->get()
            ->reduce(
                fn (string $carry, Payment $payment): string => LearnerAccount::add($carry, (string) $payment->amount),
                '0.00',
            );

        $totalArrears = Invoice::query()
            ->active()
            ->with(['allocations.payment'])
            ->whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::Partial])
            ->whereDate('due_on', '<', today())
            ->get()
            ->reduce(
                fn (string $carry, Invoice $invoice): string => LearnerAccount::add($carry, $invoice->amount_due),
                '0.00',
            );

        $incompleteSchoolListCount = Application::query()
            ->active()
            ->where(function (Builder $query): void {
                $query->whereDoesntHave('learnerEnrolmentItems', fn (Builder $query) => $query->forCurrentCatalog())
                    ->orWhereHas('learnerEnrolmentItems', fn (Builder $query) => $query->forCurrentCatalog()->outstanding());
            })
            ->count();

        $overdueLearnerCount = Learner::query()
            ->whereHas('invoices', function (Builder $query): void {
                $query->active()
                    ->whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::Partial])
                    ->whereDate('due_on', '<', today());
            })
            ->count();

        return view('admin.dashboard', [
            'applicationCount' => Application::query()->active()->count(),
            'enrolledCount' => Application::query()->active()->count(),
            'learnerCount' => Learner::query()->count(),
            'userCount' => User::query()->count(),
            'collectedThisMonth' => $collectedThisMonth,
            'totalArrears' => $totalArrears,
            'incompleteSchoolListCount' => $incompleteSchoolListCount,
            'openInvoiceCount' => Invoice::query()->active()->open()->count(),
            'overdueLearnerCount' => $overdueLearnerCount,
            'paymentsThisMonthCount' => Payment::query()
                ->active()
                ->where('status', PaymentStatus::Recorded)
                ->whereYear('paid_on', now()->year)
                ->whereMonth('paid_on', now()->month)
                ->count(),
            'recentApplications' => Application::query()
                ->active()
                ->with(['learner', 'schoolClass'])
                ->latest()
                ->limit(5)
                ->get(),
            'recentPayments' => Payment::query()
                ->active()
                ->with('learner')
                ->latest('paid_on')
                ->limit(5)
                ->get(),
        ]);
    }
}
