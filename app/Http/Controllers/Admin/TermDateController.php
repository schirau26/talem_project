<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTermDateRequest;
use App\Http\Requests\UpdateTermDateRequest;
use App\Models\AcademicYear;
use App\Models\TermDate;
use App\Support\TableSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TermDateController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', TermDate::class);

        $tableSort = TableSort::fromRequest($request, ['name', 'starts_on', 'ends_on'], 'starts_on', 'desc');

        $termDates = TermDate::query()
            ->with('academicYear')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();

                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhereHas('academicYear', fn ($query) => $query->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->orderBy($tableSort['sort'], $tableSort['direction'])
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.term-dates.index', [
            'termDates' => $termDates,
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', TermDate::class);

        return view('admin.term-dates.create', [
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
        ]);
    }

    public function store(StoreTermDateRequest $request): RedirectResponse
    {
        $termDate = TermDate::query()->create($request->validated());

        return redirect()
            ->route('admin.term-dates.show', $termDate)
            ->with('status', 'Term dates created.');
    }

    public function show(TermDate $termDate): View
    {
        $this->authorize('view', $termDate);

        $termDate->load('academicYear');

        return view('admin.term-dates.show', [
            'termDate' => $termDate,
        ]);
    }

    public function edit(TermDate $termDate): View
    {
        $this->authorize('update', $termDate);

        return view('admin.term-dates.edit', [
            'termDate' => $termDate,
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
        ]);
    }

    public function update(UpdateTermDateRequest $request, TermDate $termDate): RedirectResponse
    {
        $termDate->update($request->validated());

        return redirect()
            ->route('admin.term-dates.show', $termDate)
            ->with('status', 'Term dates updated.');
    }

    public function destroy(TermDate $termDate): RedirectResponse
    {
        $this->authorize('delete', $termDate);

        $termDate->delete();

        return redirect()
            ->route('admin.term-dates.index')
            ->with('status', 'Term dates deleted.');
    }
}
