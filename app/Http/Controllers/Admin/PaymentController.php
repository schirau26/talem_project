<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RecordPayment;
use App\Actions\ReversePayment;
use App\Enums\PaymentStatus;
use App\Enums\ReceivedPaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Learner;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        $payments = Payment::query()
            ->with(['learner', 'guardian', 'receivedBy'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();

                $query->where(function ($query) use ($search): void {
                    $query->where('reference', 'like', '%'.$search.'%')
                        ->orWhereHas('learner', function ($query) use ($search): void {
                            $query->where('first_names', 'like', '%'.$search.'%')
                                ->orWhere('surname', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($request->filled('method'), fn ($query) => $query->where('method', $request->string('method')->toString()))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->latest('paid_on')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'methods' => ReceivedPaymentMethod::cases(),
            'statuses' => PaymentStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Payment::class);

        $selectedLearner = $request->filled('learner_id')
            ? Learner::query()->with(['guardians', 'invoices.allocations.payment', 'payments'])->find($request->integer('learner_id'))
            : null;

        return view('admin.payments.create', [
            'learners' => Learner::query()->with('guardians')->orderBy('surname')->orderBy('first_names')->get(),
            'methods' => ReceivedPaymentMethod::cases(),
            'selectedLearner' => $selectedLearner,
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

    public function show(Payment $payment): View
    {
        $this->authorize('view', $payment);

        $payment->load(['learner', 'guardian', 'receivedBy', 'allocations.invoice']);

        return view('admin.payments.show', [
            'payment' => $payment,
        ]);
    }

    public function reverse(Payment $payment, ReversePayment $reversePayment): RedirectResponse
    {
        $this->authorize('reverse', $payment);

        $reversePayment->handle($payment);

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with('status', 'Payment reversed.');
    }
}
