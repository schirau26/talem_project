@extends('layouts.admin')

@section('title', 'School list fees')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">School list fees</h1>
        <p class="mt-1 text-sm text-navy/60">Prices used when extra enrolment invoices are created. Changing a price does not rewrite invoices that were already issued.</p>
    </div>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.school-list-fees.index" column="item" label="Item" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.school-list-fees.index" column="amount" label="Amount" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.school-list-fees.index" column="status" label="Status" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($schoolListFees as $schoolListFee)
                    <tr
                        data-row-href="{{ route('admin.school-list-fees.edit', $schoolListFee) }}"
                        tabindex="0"
                        aria-label="Edit {{ $schoolListFee->name }}"
                    >
                        <td class="px-4 py-3">{{ $schoolListFee->name }}</td>
                        <td class="px-4 py-3">
                            N$ {{ $schoolListFee->amount }}
                            @if ($schoolListFee->reregistration_amount !== null)
                                <span class="text-navy/60"> / re-reg N$ {{ $schoolListFee->reregistration_amount }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <x-status-badge :tone="$schoolListFee->is_active ? 'green' : 'slate'">{{ $schoolListFee->is_active ? 'Active' : 'Inactive' }}</x-status-badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.school-list-fees.edit', $schoolListFee) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-navy/60">No school list fees found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
