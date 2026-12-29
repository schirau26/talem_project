<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSchoolListFeeRequest;
use App\Models\SchoolListFee;
use App\Support\TableCollectionSort;
use App\Support\TableSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolListFeeController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SchoolListFee::class);

        $tableSort = TableSort::fromRequest(
            $request,
            ['item', 'amount', 'status'],
            'item',
        );

        $schoolListFees = SchoolListFee::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($request->filled('sort')) {
            $schoolListFees = TableCollectionSort::by(
                $schoolListFees,
                $tableSort['direction'],
                function (SchoolListFee $schoolListFee) use ($tableSort): string {
                    return match ($tableSort['sort']) {
                        'amount' => (string) $schoolListFee->amount,
                        'status' => $schoolListFee->is_active ? 'Active' : 'Inactive',
                        default => (string) $schoolListFee->name,
                    };
                },
            );
        }

        return view('admin.school-list-fees.index', [
            'schoolListFees' => $schoolListFees,
            'sort' => $request->filled('sort') ? $tableSort['sort'] : '',
            'direction' => $tableSort['direction'],
        ]);
    }

    public function edit(SchoolListFee $schoolListFee): View
    {
        $this->authorize('update', $schoolListFee);

        return view('admin.school-list-fees.edit', [
            'schoolListFee' => $schoolListFee,
        ]);
    }

    public function update(UpdateSchoolListFeeRequest $request, SchoolListFee $schoolListFee): RedirectResponse
    {
        $schoolListFee->update($request->safe()->only([
            'name',
            'amount',
            'reregistration_amount',
            'is_active',
        ]));

        return redirect()
            ->route('admin.school-list-fees.index')
            ->with('status', 'School list fee updated.');
    }
}
