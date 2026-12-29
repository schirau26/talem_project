@extends('layouts.admin')

@section('title', 'List items')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">List items</h1>
            <p class="mt-1 text-sm text-navy/60">Items that appear on a child's school list when they register or re-register.</p>
        </div>
        <a href="{{ route('admin.enrolment-items.create') }}" class="ui-btn-primary">New list item</a>
    </div>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header route-name="admin.enrolment-items.index" column="item" label="Item" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.enrolment-items.index" column="description" label="Description" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header route-name="admin.enrolment-items.index" column="applies_to" label="Applies to" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($enrolmentItems as $enrolmentItem)
                    <tr
                        data-row-href="{{ route('admin.enrolment-items.show', $enrolmentItem) }}"
                        tabindex="0"
                        aria-label="Open {{ $enrolmentItem->name }}"
                    >
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.enrolment-items.show', $enrolmentItem) }}" class="ui-link">{{ $enrolmentItem->name }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $enrolmentItem->description ?: '-' }}</td>
                        <td class="px-4 py-3">{{ $enrolmentItem->appliesToLabel() }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.enrolment-items.edit', $enrolmentItem) }}" class="ui-link inline-flex items-center gap-1">
                                <x-icon name="pencil" class="h-4 w-4" />
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-navy/60">No school list items found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
