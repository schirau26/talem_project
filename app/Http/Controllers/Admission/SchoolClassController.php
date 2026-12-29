<?php

namespace App\Http\Controllers\Admission;

use App\Actions\AssignTeacherToClass;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSchoolClassRequest;
use App\Http\Requests\StoreSchoolClassTeacherRequest;
use App\Http\Requests\UpdateSchoolClassRequest;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Support\TableSort;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SchoolClass::class);

        $tableSort = TableSort::fromRequest($request, ['name', 'sort_order'], 'sort_order');
        $currentYear = AcademicYear::query()->where('is_current', true)->first();

        $schoolClasses = SchoolClass::query()
            ->with(['teachers' => function ($query) use ($currentYear): void {
                if ($currentYear === null) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->wherePivot('academic_year_id', $currentYear->id);
                }

                $query->orderBy('surname')->orderBy('first_names');
            }])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $query->where('name', 'like', '%'.$request->string('search')->toString().'%');
            })
            ->orderBy($tableSort['sort'], $tableSort['direction'])
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.school-classes.index', [
            'schoolClasses' => $schoolClasses,
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', SchoolClass::class);

        return view('admin.school-classes.create');
    }

    public function store(StoreSchoolClassRequest $request): RedirectResponse
    {
        $schoolClass = SchoolClass::query()->create($request->validated());

        return redirect()
            ->route('admin.school-classes.show', $schoolClass)
            ->with('status', 'School class created.');
    }

    public function show(Request $request, SchoolClass $schoolClass): View
    {
        $this->authorize('view', $schoolClass);

        $academicYears = AcademicYear::query()->orderByDesc('name')->get();
        $selectedYear = $academicYears->firstWhere('id', $request->integer('academic_year_id'))
            ?? $academicYears->firstWhere('is_current', true)
            ?? $academicYears->first();

        $assignedTeachers = $selectedYear === null
            ? collect()
            : $schoolClass->teachers()
                ->wherePivot('academic_year_id', $selectedYear->id)
                ->orderBy('surname')
                ->orderBy('first_names')
                ->get();

        $availableTeachers = Teacher::query()
            ->active()
            ->ordered()
            ->when(
                $assignedTeachers->isNotEmpty(),
                fn ($query) => $query->whereKeyNot($assignedTeachers->modelKeys()),
            )
            ->get();

        return view('admin.school-classes.show', [
            'schoolClass' => $schoolClass,
            'academicYears' => $academicYears,
            'selectedYear' => $selectedYear,
            'assignedTeachers' => $assignedTeachers,
            'availableTeachers' => $availableTeachers,
        ]);
    }

    public function edit(SchoolClass $schoolClass): View
    {
        $this->authorize('update', $schoolClass);

        return view('admin.school-classes.edit', [
            'schoolClass' => $schoolClass,
        ]);
    }

    public function update(UpdateSchoolClassRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->update($request->validated());

        return redirect()
            ->route('admin.school-classes.show', $schoolClass)
            ->with('status', 'School class updated.');
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        $this->authorize('delete', $schoolClass);

        if ($schoolClass->teachers()->exists()) {
            return back()->withErrors([
                'school_class' => 'This class cannot be deleted while teacher assignments still use it.',
            ]);
        }

        if ($schoolClass->enrolmentItems()->exists()) {
            return back()->withErrors([
                'school_class' => 'This class cannot be deleted while list items still use it.',
            ]);
        }

        try {
            $schoolClass->delete();
        } catch (QueryException) {
            return back()->withErrors([
                'school_class' => 'This class cannot be deleted while applications still use it.',
            ]);
        }

        return redirect()
            ->route('admin.school-classes.index')
            ->with('status', 'School class deleted.');
    }

    public function storeTeacher(
        StoreSchoolClassTeacherRequest $request,
        SchoolClass $schoolClass,
        AssignTeacherToClass $assignTeacherToClass,
    ): RedirectResponse {
        $academicYear = AcademicYear::query()->findOrFail($request->integer('academic_year_id'));
        $teacher = Teacher::query()->findOrFail($request->integer('teacher_id'));

        $assignTeacherToClass->handle($schoolClass, $teacher, $academicYear);

        return redirect()
            ->route('admin.school-classes.show', [
                'school_class' => $schoolClass,
                'academic_year_id' => $academicYear->id,
            ])
            ->with('status', 'Teacher assigned.');
    }

    public function destroyTeacher(Request $request, SchoolClass $schoolClass, Teacher $teacher): RedirectResponse
    {
        $this->authorize('update', $schoolClass);

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $schoolClass->teachers()
            ->wherePivot('academic_year_id', $validated['academic_year_id'])
            ->detach($teacher->id);

        return redirect()
            ->route('admin.school-classes.show', [
                'school_class' => $schoolClass,
                'academic_year_id' => $validated['academic_year_id'],
            ])
            ->with('status', 'Teacher removed from this class.');
    }
}
