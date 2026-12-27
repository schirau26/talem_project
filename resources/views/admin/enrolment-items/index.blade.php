@extends('layouts.admin')

@section('title', 'List items')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">List items</h1>
        <p class="mt-1 text-sm text-navy/60">Catalog of paid fees and received items used when a child registers or re-registers.</p>
    </div>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.enrolment-items.index" column="item" label="Item" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.enrolment-items.index" column="type" label="Type" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.enrolment-items.index" column="amount" label="Amount" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.enrolment-items.index" column="applies_to" label="Applies to" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.enrolment-items.index" column="status" label="Status" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($enrolmentItems as $enrolmentItem)
                    <tr
                        data-row-href="{{ route('admin.enrolment-items.edit', $enrolmentItem) }}"
                        tabindex="0"
                        aria-label="Edit {{ $enrolmentItem->name }}"
                    >
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $enrolmentItem->name }}</p>
                            @if ($enrolmentItem->description)
                                <p class="mt-1 text-navy/60">{{ $enrolmentItem->description }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $enrolmentItem->kind?->getLabel() }}</td>
                        <td class="px-4 py-3">
                            @if ($enrolmentItem->amount !== null)
                                N$ {{ $enrolmentItem->amount }}
                                @if ($enrolmentItem->reregistration_amount !== null)
                                    <span class="text-navy/60"> / re-reg N$ {{ $enrolmentItem->reregistration_amount }}</span>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            {{ $enrolmentItem->gender?->getLabel() ?? 'All children' }}
                            @if ($enrolmentItem->term_number)
                                · Term {{ $enrolmentItem->term_number }}
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <x-status-badge :tone="$enrolmentItem->is_active ? 'green' : 'slate'">{{ $enrolmentItem->is_active ? 'Active' : 'Inactive' }}</x-status-badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.enrolment-items.edit', $enrolmentItem) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-navy/60">No school list items found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
