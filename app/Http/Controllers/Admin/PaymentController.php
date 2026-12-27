<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GeneratePaymentReceipt;
use App\Actions\GeneratePaymentReference;
use App\Actions\RecordPayment;
use App\Actions\ReversePayment;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\ReceivedPaymentMethod;
use App\Support\LearnerAccount;
use App\Support\PaymentItemChoice;
use App\Support\TableCollectionSort;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $this->authorize('viewAny', Payment::class);

        $tableSort = TableSort::fromRequest(
            $request,
            ['date', 'learner', 'method', 'amount', 'reference', 'status'],
            'date',
            'desc',
        );
        $filteredPayments = $this->sortPayments($this->filteredPayments($request)->get(), $tableSort);

        if ($request->boolean('export')) {
            return $this->csv($filteredPayments);
        }

        return view('admin.payments.index', [
            'payments' => $this->paginate($filteredPayments, $request),
            'totals' => $this->totals($filteredPayments),
            'recordCount' => $filteredPayments->count(),
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
            'learners' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
            'methods' => ReceivedPaymentMethod::query()->ordered()->get(),
            'statuses' => PaymentStatus::cases(),
        ]);
    }

    /**
     * @return Builder<Payment>
     */
    protected function filteredPayments(Request $request): Builder
    {
        return Payment::query()
            ->active()
            ->with(['learner', 'guardian', 'receivedBy', 'receivedPaymentMethod'])
            ->when($request->filled('learner_id'), fn ($query) => $query->where('learner_id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), function ($query) use ($request): void {
                $query->whereHas('learner', fn ($query) => $query->studentNumber($request->string('student_number')->toString()));
            })
            ->when($request->filled('method'), fn ($query) => $query->where('payment_method_id', $request->integer('method')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()));
    }

    /**
     * @param  Collection<int, Payment>  $payments
     * @param  array{sort: string, direction: 'asc'|'desc'}  $tableSort
     * @return Collection<int, Payment>
     */
    protected function sortPayments(Collection $payments, array $tableSort): Collection
    {
        return TableCollectionSort::by($payments, $tableSort['direction'], function (Payment $payment) use ($tableSort): string {
            $value = match ($tableSort['sort']) {
                'learner' => trim(($payment->learner?->surname ?? '').' '.($payment->learner?->first_names ?? '')),
                'method' => $payment->methodLabel(),
                'amount' => (string) $payment->amount,
                'reference' => (string) ($payment->reference ?? ''),
                'status' => (string) ($payment->status?->getLabel() ?? ''),
                default => $payment->paid_on?->toDateString() ?? '',
            };

            return $value.'|'.str_pad((string) $payment->id, 10, '0', STR_PAD_LEFT);
        });
    }

    /**
     * @param  Collection<int, Payment>  $payments
     * @return array{Amount: string}
     */
    protected function totals(Collection $payments): array
    {
        return [
            'Amount' => $payments->reduce(
                fn (string $carry, Payment $payment): string => LearnerAccount::add($carry, (string) $payment->amount),
                '0.00',
            ),
        ];
    }

    /**
     * @param  Collection<int, Payment>  $payments
     * @return LengthAwarePaginator<int, Payment>
     */
    protected function paginate(Collection $payments, Request $request): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 15;

        return (new LengthAwarePaginator(
            $payments->forPage($page, $perPage)->values(),
            $payments->count(),
            $perPage,
            $page,
            ['path' => $request->url()],
        ))->withQueryString();
    }

    /**
     * @param  Collection<int, Payment>  $payments
     */
    protected function csv(Collection $payments): StreamedResponse
    {
        return response()->streamDownload(function () use ($payments): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Date', 'Student number', 'Learner', 'Method', 'Amount', 'Reference', 'Status']);

            foreach ($payments as $payment) {
                fputcsv($handle, [
                    $payment->paid_on?->toDateString() ?? '',
                    $payment->learner?->student_number ?? '',
                    $payment->learner?->full_name ?? '',
                    $payment->methodLabel(),
                    (string) $payment->amount,
                    $payment->reference ?? '',
                    $payment->status?->getLabel() ?? '',
                ]);
            }

            fclose($handle);
        }, 'payments.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function create(Request $request, GeneratePaymentReference $generatePaymentReference): View
    {
        $this->authorize('create', Payment::class);

        $selectedLearnerId = old('learner_id', $request->input('learner_id'));
        $selectedLearner = filled($selectedLearnerId)
            ? Learner::query()->with(['guardians', 'invoices.allocations.payment', 'payments'])->find((int) $selectedLearnerId)
            : null;

        return view('admin.payments.create', [
            'learners' => Learner::query()->with('guardians')->orderBy('surname')->orderBy('first_names')->get(),
            'methods' => ReceivedPaymentMethod::query()->active()->ordered()->get(),
            'selectedLearner' => $selectedLearner,
            'payableItems' => $selectedLearner ? PaymentItemChoice::formItems($selectedLearner) : [],
            'nextPaymentReference' => $selectedLearner ? $generatePaymentReference->preview($selectedLearner) : null,
        ]);
    }

    public function store(StorePaymentRequest $request, RecordPayment $recordPayment): RedirectResponse
    {
        $payment = $recordPayment->handle([
            ...$request->validated(),
            'received_by_user_id' => $request->user()?->id,
        ]);

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with('status', 'Payment recorded.');
    }

    public function show(Request $request, Payment $payment): View
    {
        abort_if($payment->isArchived(), 404);

        $this->authorize('view', $payment);

        $payment->load(['learner', 'guardian', 'receivedBy', 'receivedPaymentMethod', 'allocations.invoice']);

        $tableSort = TableSort::fromRequest($request, ['invoice', 'amount'], 'invoice');
        $payment->setRelation('allocations', TableCollectionSort::by(
            $payment->allocations,
            $tableSort['direction'],
            function (PaymentAllocation $allocation) use ($tableSort): string {
                return match ($tableSort['sort']) {
                    'amount' => (string) $allocation->amount,
                    default => (string) ($allocation->invoice?->description ?? ''),
                };
            },
        ));

        return view('admin.payments.show', [
            'payment' => $payment,
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
        ]);
    }

    public function receipt(Payment $payment, GeneratePaymentReceipt $generatePaymentReceipt): StreamedResponse
    {
        $this->authorize('view', $payment);

        if (blank($payment->receipt_path) || Storage::disk('local')->missing($payment->receipt_path)) {
            $generatePaymentReceipt->handle($payment);
            $payment->refresh();
        }

        abort_if(blank($payment->receipt_path) || Storage::disk('local')->missing($payment->receipt_path), 404);

        return Storage::disk('local')->download(
            $payment->receipt_path,
            $generatePaymentReceipt->downloadName($payment),
        );
    }

    public function reverse(Payment $payment, ReversePayment $reversePayment): RedirectResponse
    {
        abort_if($payment->isArchived(), 404);

        $this->authorize('reverse', $payment);

        $reversePayment->handle($payment);

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with('status', 'Payment reversed.');
    }
}
