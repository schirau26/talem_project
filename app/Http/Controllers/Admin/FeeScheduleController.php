<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFeeScheduleRequest;
use App\Http\Requests\UpdateFeeScheduleRequest;
use App\Models\AcademicYear;
use App\Models\FeeSchedule;
use App\Support\TableSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', FeeSchedule::class);

        $tableSort = TableSort::fromRequest($request, ['year', 'due_day'], 'year', 'desc');

        $feeSchedules = FeeSchedule::query()
            ->with('academicYear')
            ->when($request->filled('academic_year_id'), fn ($query) => $query->where('academic_year_id', $request->integer('academic_year_id')))
            ->when(
                $tableSort['sort'] === 'due_day',
                fn ($query) => $query->orderBy('due_day', $tableSort['direction']),
                fn ($query) => $query->orderBy(
                    AcademicYear::query()->select('name')->whereColumn('academic_years.id', 'fee_schedules.academic_year_id'),
                    $tableSort['direction'],
                ),
            )
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.fee-schedules.index', [
            'feeSchedules' => $feeSchedules,
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', FeeSchedule::class);

        return view('admin.fee-schedules.create', $this->formOptions());
    }

    public function store(StoreFeeScheduleRequest $request): RedirectResponse
    {
        $feeSchedule = FeeSchedule::query()->create($request->validated());

        return redirect()
            ->route('admin.fee-schedules.show', $feeSchedule)
            ->with('status', 'Fee schedule created.');
    }

    public function show(FeeSchedule $feeSchedule): View
    {
        $this->authorize('view', $feeSchedule);

        $feeSchedule->load('academicYear');

        return view('admin.fee-schedules.show', [
            'feeSchedule' => $feeSchedule,
        ]);
    }

    public function edit(FeeSchedule $feeSchedule): View
    {
        $this->authorize('update', $feeSchedule);

        return view('admin.fee-schedules.edit', [
            ...$this->formOptions(),
            'feeSchedule' => $feeSchedule,
        ]);
    }

    public function update(UpdateFeeScheduleRequest $request, FeeSchedule $feeSchedule): RedirectResponse
    {
        $feeSchedule->update($request->validated());

        return redirect()
            ->route('admin.fee-schedules.show', $feeSchedule)
            ->with('status', 'Fee schedule updated.');
    }

    public function destroy(FeeSchedule $feeSchedule): RedirectResponse
    {
        $this->authorize('delete', $feeSchedule);

        $feeSchedule->delete();

        return redirect()
            ->route('admin.fee-schedules.index')
            ->with('status', 'Fee schedule deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
        ];
    }
}
