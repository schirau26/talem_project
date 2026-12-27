@extends('layouts.admin')

@section('title', ($application->learner?->full_name ?? 'School list').' school list')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold">{{ $application->learner?->filterLabel() }}</h1>
            <p class="mt-1 text-sm text-navy/60">
                {{ $application->schoolClass?->name }} · {{ $application->academicYear?->name }}
                · {{ $doneCount }} / {{ $totalCount }} done
                @if ($application->is_reregistration)
                    · Re-registration
                @endif
            </p>
        </div>
        <a href="{{ $application->isArchived() ? route('admin.archives.school-lists.index') : route('admin.school-lists.index') }}" class="ui-btn-secondary">Back to school list</a>
    </div>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <x-table-sort-header :route-name="$application->isArchived() ? 'admin.archives.school-lists.show' : 'admin.school-lists.show'" :route-parameters="['application' => $application]" column="item" label="Item" :sort="$sort" :direction="$direction" />
                    <x-table-sort-header :route-name="$application->isArchived() ? 'admin.archives.school-lists.show' : 'admin.school-lists.show'" :route-parameters="['application' => $application]" column="type" label="Type" :sort="$sort" :direction="$direction" />
                    @if ($application->isArchived())
                        <x-table-sort-header route-name="admin.archives.school-lists.show" :route-parameters="['application' => $application]" column="amount" label="Amount" :sort="$sort" :direction="$direction" />
                    @endif
                    <x-table-sort-header :route-name="$application->isArchived() ? 'admin.archives.school-lists.show' : 'admin.school-lists.show'" :route-parameters="['application' => $application]" column="status" label="Status" :sort="$sort" :direction="$direction" />
                    <th class="px-4 py-3 font-medium">Record</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $item->enrolmentItem?->name }}</p>
                            @if ($item->enrolmentItem?->description)
                                <p class="mt-1 text-navy/60">{{ $item->enrolmentItem->description }}</p>
                            @endif
                            @if ($item->notes)
                                <p class="mt-1 text-navy/60">Note: {{ $item->notes }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $item->enrolmentItem?->kind?->getLabel() }}</td>
                        @if ($application->isArchived())
                            <td class="px-4 py-3">{{ $item->amount !== null ? 'N$ '.$item->amount : '-' }}</td>
                        @endif
                        <td class="px-4 py-3">
                            <x-status-badge :tone="$item->status?->badgeTone() ?? 'navy'">{{ $item->status?->getLabel() }}</x-status-badge>
                            @if ($item->recorded_on)
                                <p class="mt-1 text-navy/60">{{ $item->recorded_on->format('M j, Y') }}{{ $item->recordedBy ? ' · '.$item->recordedBy->name : '' }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($application->isArchived() || $item->isArchived())
                                <span class="text-navy/60">View only</span>
                            @else
                                <form method="POST" action="{{ route('admin.learner-enrolment-items.update', $item) }}" class="flex flex-col gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="ui-input">
                                        <option value="outstanding" @selected($item->status?->value === 'outstanding')>Outstanding</option>
                                        @if ($item->enrolmentItem?->kind?->value === 'paid')
                                            <option value="paid" @selected($item->status?->value === 'paid')>Paid</option>
                                        @else
                                            <option value="received" @selected($item->status?->value === 'received')>Received</option>
                                        @endif
                                    </select>
                                    <input type="text" name="notes" value="{{ old('notes', $item->notes) }}" placeholder="Optional note" class="ui-input">
                                    <button type="submit" class="ui-btn-primary">Save</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $application->isArchived() ? 5 : 4 }}" class="px-4 py-8 text-center text-navy/60">No school list items have been created yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
