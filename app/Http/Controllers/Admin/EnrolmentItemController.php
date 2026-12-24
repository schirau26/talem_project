<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateEnrolmentItemRequest;
use App\Models\EnrolmentItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EnrolmentItemController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', EnrolmentItem::class);

        return view('admin.enrolment-items.index', [
            'enrolmentItems' => EnrolmentItem::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function edit(EnrolmentItem $enrolmentItem): View
    {
        $this->authorize('update', $enrolmentItem);

        return view('admin.enrolment-items.edit', [
            'enrolmentItem' => $enrolmentItem,
        ]);
    }

    public function update(UpdateEnrolmentItemRequest $request, EnrolmentItem $enrolmentItem): RedirectResponse
    {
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
