<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GenerateClassRegister;
use App\Http\Controllers\Controller;
use App\Http\Requests\DownloadClassRegisterRequest;
use App\Models\SchoolClass;
use App\Models\TermDate;
use App\Support\ClassRegisterWeeks;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ClassRegisterController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SchoolClass::class);

        $schoolClasses = SchoolClass::query()->orderBy('sort_order')->orderBy('name')->get();
        $termDates = TermDate::query()->with('academicYear')->orderByDesc('starts_on')->orderBy('name')->get();
        $selectedClass = $schoolClasses->firstWhere('id', $request->integer('school_class_id'));
        $selectedTerm = $termDates->firstWhere('id', $request->integer('term_date_id'));

        $teachers = collect();

        if ($selectedClass !== null && $selectedTerm !== null) {
            $teachers = $selectedClass->teachers()
                ->wherePivot('academic_year_id', $selectedTerm->academic_year_id)
                ->orderBy('surname')
                ->orderBy('first_names')
                ->get();
        }

        return view('admin.class-register.index', [
            'schoolClasses' => $schoolClasses,
            'termDates' => $termDates,
            'teachers' => $teachers,
            'selectedClassId' => $selectedClass?->id,
            'selectedTermId' => $selectedTerm?->id,
            'nextMonday' => ClassRegisterWeeks::nextMonday(),
        ]);
    }

    public function download(DownloadClassRegisterRequest $request, GenerateClassRegister $generateClassRegister): BinaryFileResponse
    {
        $schoolClass = SchoolClass::query()->findOrFail($request->integer('school_class_id'));
        $termDate = TermDate::query()->with('academicYear')->findOrFail($request->integer('term_date_id'));
        $monday = $request->startMonday();

        $path = $generateClassRegister->handle(
            $schoolClass,
            $termDate,
            $request->integer('teacher_id'),
            $monday,
            $request->integer('weeks'),
        );

        return response()
            ->download($path, $generateClassRegister->downloadName($schoolClass, $termDate, $monday))
            ->deleteFileAfterSend(true);
    }
}
