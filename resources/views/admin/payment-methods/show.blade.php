@extends('layouts.admin')

@section('title', $paymentMethod->name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-display text-2xl font-bold">{{ $paymentMethod->name }}</h1>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.payment-methods.index') }}" class="ui-btn-secondary">Back to payment methods</a>
            <a href="{{ route('admin.payment-methods.edit', $paymentMethod) }}" class="ui-btn-primary">Edit</a>
            <form method="POST" action="{{ route('admin.payment-methods.destroy', $paymentMethod) }}" data-confirm="Delete this payment method?">
                @csrf
                @method('DELETE')
                <button type="submit" class="ui-btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <section class="ui-panel">
        <dl class="grid gap-4 md:grid-cols-2 text-sm">
            <div><dt class="text-navy/60">Reference required</dt><dd class="mt-1">{{ $paymentMethod->requires_reference ? 'Yes' : 'No' }}</dd></div>
            <div><dt class="text-navy/60">Active</dt><dd class="mt-1">{{ $paymentMethod->is_active ? 'Yes' : 'No' }}</dd></div>
            <div><dt class="text-navy/60">Sort order</dt><dd class="mt-1">{{ $paymentMethod->sort_order }}</dd></div>
        </dl>
    </section>
@endsection
