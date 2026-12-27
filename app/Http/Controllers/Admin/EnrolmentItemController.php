<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateEnrolmentItemRequest;
use App\Models\EnrolmentItem;
use App\Support\TableCollectionSort;
use App\Support\TableSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnrolmentItemController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', EnrolmentItem::class);

        $tableSort = TableSort::fromRequest(
            $request,
            ['item', 'type', 'amount', 'applies_to', 'status'],
            'item',
        );

        $enrolmentItems = EnrolmentItem::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($request->filled('sort')) {
            $enrolmentItems = TableCollectionSort::by(
                $enrolmentItems,
                $tableSort['direction'],
                function (EnrolmentItem $enrolmentItem) use ($tableSort): string {
                    return match ($tableSort['sort']) {
                        'type' => (string) ($enrolmentItem->kind?->getLabel() ?? ''),
                        'amount' => (string) ($enrolmentItem->amount ?? ''),
                        'applies_to' => ($enrolmentItem->gender?->getLabel() ?? 'All children').' '.($enrolmentItem->term_number ?? ''),
                        'status' => $enrolmentItem->is_active ? 'Active' : 'Inactive',
                        default => (string) $enrolmentItem->name,
                    };
                },
            );
        }

        return view('admin.enrolment-items.index', [
            'enrolmentItems' => $enrolmentItems,
            'sort' => $request->filled('sort') ? $tableSort['sort'] : '',
            'direction' => $tableSort['direction'],
        ]);
    }

    public function edit(EnrolmentItem $enrolmentItem): View
    {
        abort_unless($enrolmentItem->is_active, 404);

        $this->authorize('update', $enrolmentItem);

        return view('admin.enrolment-items.edit', [
            'enrolmentItem' => $enrolmentItem,
        ]);
    }

    public function update(UpdateEnrolmentItemRequest $request, EnrolmentItem $enrolmentItem): RedirectResponse
    {
        abort_unless($enrolmentItem->is_active, 404);

        $enrolmentItem->update($request->safe()->only([
            'name',
            'amount',
            'reregistration_amount',
            'description',
            'is_active',
        ]));

        return redirect()
            ->route('admin.enrolment-items.index')
            ->with('status', 'School list item updated.');
    }
}
