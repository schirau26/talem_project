<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReceivedPaymentMethodRequest;
use App\Http\Requests\UpdateReceivedPaymentMethodRequest;
use App\Models\ReceivedPaymentMethod;
use App\Support\TableSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceivedPaymentMethodController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ReceivedPaymentMethod::class);

        $tableSort = TableSort::fromRequest(
            $request,
            ['name', 'requires_reference', 'is_active', 'sort_order'],
            'sort_order',
        );

        $paymentMethods = ReceivedPaymentMethod::query()
            ->when($request->filled('search'), function ($query) use ($request): void {
                $query->where('name', 'like', '%'.$request->string('search')->toString().'%');
            })
            ->orderBy($tableSort['sort'], $tableSort['direction'])
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.payment-methods.index', [
            'paymentMethods' => $paymentMethods,
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', ReceivedPaymentMethod::class);

        return view('admin.payment-methods.create');
    }

    public function store(StoreReceivedPaymentMethodRequest $request): RedirectResponse
    {
        $paymentMethod = ReceivedPaymentMethod::query()->create($request->validated());

        return redirect()
            ->route('admin.payment-methods.show', $paymentMethod)
            ->with('status', 'Payment method created.');
    }

    public function show(ReceivedPaymentMethod $paymentMethod): View
    {
        $this->authorize('view', $paymentMethod);

        return view('admin.payment-methods.show', [
            'paymentMethod' => $paymentMethod,
        ]);
    }

    public function edit(ReceivedPaymentMethod $paymentMethod): View
    {
        $this->authorize('update', $paymentMethod);

        return view('admin.payment-methods.edit', [
            'paymentMethod' => $paymentMethod,
        ]);
    }

    public function update(UpdateReceivedPaymentMethodRequest $request, ReceivedPaymentMethod $paymentMethod): RedirectResponse
    {
        $paymentMethod->update($request->validated());

        return redirect()
            ->route('admin.payment-methods.show', $paymentMethod)
            ->with('status', 'Payment method updated.');
    }

    public function destroy(ReceivedPaymentMethod $paymentMethod): RedirectResponse
    {
        $this->authorize('delete', $paymentMethod);

        if ($paymentMethod->payments()->exists()) {
            return back()->withErrors([
                'payment_method' => 'This payment method cannot be deleted while payments still use it. Disable it instead.',
            ]);
        }

        $paymentMethod->delete();

        return redirect()
            ->route('admin.payment-methods.index')
            ->with('status', 'Payment method deleted.');
    }
}
