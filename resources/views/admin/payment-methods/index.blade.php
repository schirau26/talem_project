@extends('layouts.admin')

@section('title', 'Payment methods')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">Payment methods</h1>
            <p class="mt-1 text-sm text-navy/60">How money is received when a payment is recorded.</p>
        </div>
        <a href="{{ route('admin.payment-methods.create') }}" class="ui-btn-primary">New payment method</a>
    </div>

    <form method="GET" action="{{ route('admin.payment-methods.index') }}" class="mb-4 flex gap-3">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name" class="w-full max-w-md ui-input">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <button type="submit" class="ui-btn-secondary">Search</button>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.payment-methods.index" column="name" label="Name" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.payment-methods.index" column="requires_reference" label="Reference required" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.payment-methods.index" column="is_active" label="Active" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.payment-methods.index" column="sort_order" label="Sort order" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($paymentMethods as $paymentMethod)
                    <tr
                        data-row-href="{{ route('admin.payment-methods.show', $paymentMethod) }}"
                        tabindex="0"
                        aria-label="Open {{ $paymentMethod->name }}"
                    >
                        <td class="px-4 py-3"><a href="{{ route('admin.payment-methods.show', $paymentMethod) }}" class="ui-link">{{ $paymentMethod->name }}</a></td>
                        <td class="px-4 py-3">{{ $paymentMethod->requires_reference ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3">{{ $paymentMethod->is_active ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3">{{ $paymentMethod->sort_order }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.payment-methods.edit', $paymentMethod) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-navy/60">No payment methods found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $paymentMethods->links() }}</div>
@endsection
