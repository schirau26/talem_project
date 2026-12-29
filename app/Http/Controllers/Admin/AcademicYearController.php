<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicYearRequest;
use App\Http\Requests\UpdateAcademicYearRequest;
use App\Models\AcademicYear;
use App\Support\TableSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AcademicYear::class);

        $tableSort = TableSort::fromRequest($request, ['name', 'starts_on', 'ends_on', 'is_current'], 'name', 'desc');

        $academicYears = AcademicYear::query()
            ->when($request->filled('search'), function ($query) use ($request): void {
                $query->where('name', 'like', '%'.$request->string('search')->toString().'%');
            })
            ->orderBy($tableSort['sort'], $tableSort['direction'])
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.academic-years.index', [
            'academicYears' => $academicYears,
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', AcademicYear::class);

        return view('admin.academic-years.create');
    }

    public function store(StoreAcademicYearRequest $request): RedirectResponse
    {
        $academicYear = DB::transaction(function () use ($request): AcademicYear {
            $attributes = $request->validated();

            if ($attributes['is_current']) {
                AcademicYear::query()->update(['is_current' => false]);
            }

            return AcademicYear::query()->create($attributes);
        });

        return redirect()
            ->route('admin.academic-years.show', $academicYear)
            ->with('status', 'Academic year created.');
    }

    public function show(AcademicYear $academicYear): View
    {
        $this->authorize('view', $academicYear);

        return view('admin.academic-years.show', [
            'academicYear' => $academicYear,
        ]);
    }

    public function edit(AcademicYear $academicYear): View
    {
        $this->authorize('update', $academicYear);

        return view('admin.academic-years.edit', [
            'academicYear' => $academicYear,
        ]);
    }

    public function update(UpdateAcademicYearRequest $request, AcademicYear $academicYear): RedirectResponse
    {
        DB::transaction(function () use ($request, $academicYear): void {
            $attributes = $request->validated();

            if ($attributes['is_current']) {
                AcademicYear::query()->whereKeyNot($academicYear->id)->update(['is_current' => false]);
            }

            $academicYear->update($attributes);
        });

        return redirect()
            ->route('admin.academic-years.show', $academicYear)
            ->with('status', 'Academic year updated.');
    }

    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        $this->authorize('delete', $academicYear);

        if ($academicYear->isInUse()) {
            return back()->withErrors([
                'academic_year' => 'This academic year cannot be deleted while applications, invoices, fee schedules, enrolment items, teacher assignments, or term dates still use it.',
            ]);
        }

        $academicYear->delete();

        return redirect()
            ->route('admin.academic-years.index')
            ->with('status', 'Academic year deleted.');
    }
}
