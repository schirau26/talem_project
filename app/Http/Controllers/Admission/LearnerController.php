<?php

namespace App\Http\Controllers\Admission;

use App\Actions\AssignLearnerStudentNumber;
use App\Actions\GenerateLearnerArrearsStatement;
use App\Actions\GenerateLearnerEnrolmentItems;
use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLearnerRequest;
use App\Models\Application;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Support\LearnerAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearnerController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $this->authorize('viewAny', Learner::class);

        $requestedSort = $request->string('sort')->toString();
        $sort = $this->learnerSortColumn($requestedSort);
        $direction = in_array($requestedSort, $this->learnerSortableColumns(), true)
            ? $this->learnerSortDirection($request)
            : 'asc';

        $filteredLearners = Learner::query()
            ->with(['applications.academicYear', 'applications.schoolClass'])
            ->tap(fn (Builder $query) => $this->applyLearnerFilters($query, $request))
            ->tap(fn (Builder $query) => $this->applyLearnerSort($query, $sort, $direction));

        if ($request->boolean('export')) {
            return $this->csv($filteredLearners->get());
        }

        $learners = $filteredLearners
            ->paginate(10)
            ->withQueryString();

        return view('admin.learners.index', [
            'learners' => $learners,
            'learnerOptions' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->orderBy('name')->get(),
            'genders' => Gender::cases(),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function show(Learner $learner, GenerateLearnerEnrolmentItems $generateLearnerEnrolmentItems): View
    {
        $this->authorize('view', $learner);

        $currentApplication = $learner->currentApplication();

        if ($currentApplication !== null && ! $currentApplication->isArchived()) {
            $generateLearnerEnrolmentItems->handle($currentApplication);
        }

        $learner->load([
            'guardians',
            'applications.academicYear',
            'applications.schoolClass',
            'invoices.allocations.payment',
            'learnerEnrolmentItems' => fn ($query) => $query->active()->forCurrentCatalog()->with(['enrolmentItem', 'academicYear', 'application']),
        ]);

        return view('admin.learners.show', [
            'learner' => $learner,
            'currentApplication' => $learner->currentApplication(),
            'primaryGuardian' => $learner->guardians->first(
                fn (Guardian $guardian): bool => (bool) $guardian->pivot?->is_primary,
            ),
            'hasArrears' => LearnerAccount::compare($learner->arrearsAmount(), '0.00') > 0,
        ]);
    }

    public function edit(Learner $learner): View
    {
        $this->authorize('update', $learner);

        return view('admin.learners.edit', [
            'learner' => $learner,
            'genders' => Gender::cases(),
        ]);
    }

    public function update(UpdateLearnerRequest $request, Learner $learner, AssignLearnerStudentNumber $assignLearnerStudentNumber): RedirectResponse
    {
        $attributes = Arr::except($request->validated(), ['passport_photo']);
        $photo = $request->file('passport_photo');

        if ($photo instanceof UploadedFile) {
            $attributes['passport_photo_path'] = $this->storePassportPhoto($learner, $photo);
        }

        $learner->update($attributes);
        $assignLearnerStudentNumber->handle($learner->fresh() ?? $learner);

        return redirect()
            ->route('admin.learners.show', $learner)
            ->with('status', 'Learner updated.');
    }

    public function arrearsStatement(Learner $learner, GenerateLearnerArrearsStatement $generateLearnerArrearsStatement): StreamedResponse
    {
        $this->authorize('view', $learner);

        $learner->load(['invoices.allocations.payment']);

        abort_if(LearnerAccount::compare($learner->arrearsAmount(), '0.00') <= 0, 404);

        $pdf = $generateLearnerArrearsStatement->handle($learner);

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf;
        }, $generateLearnerArrearsStatement->downloadName($learner), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function passportPhoto(Learner $learner): StreamedResponse
    {
        $this->authorize('view', $learner);

        $path = $learner->passport_photo_path;

        abort_if(blank($path) || Storage::disk('local')->missing($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function destroy(Learner $learner): RedirectResponse
    {
        $this->authorize('delete', $learner);

        return redirect()
            ->route('admin.learners.show', $learner)
            ->withErrors([
                'learner' => 'Delete the application to remove this child.',
            ]);
    }

    /**
     * Limit the learners table by the selected learner and each column filter.
     *
     * @param  Builder<Learner>  $query
     */
    protected function applyLearnerFilters(Builder $query, Request $request): void
    {
        $query
            ->when($request->filled('learner_id'), fn (Builder $query) => $query->where('id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), fn (Builder $query) => $query->studentNumber($request->string('student_number')->toString()))
            ->when($request->filled('first_names'), function (Builder $query) use ($request): void {
                $term = $request->string('first_names')->toString();

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('first_names', 'like', '%'.$term.'%')
                        ->orWhere('student_number', 'like', '%'.$term.'%');
                });
            })
            ->when($request->filled('surname'), function (Builder $query) use ($request): void {
                $term = $request->string('surname')->toString();

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('surname', 'like', '%'.$term.'%')
                        ->orWhere('student_number', 'like', '%'.$term.'%');
                });
            })
            ->when($request->filled('date_of_birth'), fn (Builder $query) => $query->whereDate('date_of_birth', $request->string('date_of_birth')->toString()))
            ->when($request->filled('school_class_id'), fn (Builder $query) => $query->where(
                $this->currentApplicationValueQuery('applications.school_class_id'),
                $request->integer('school_class_id'),
            ));

        $gender = Gender::tryFrom($request->string('gender')->toString());

        if ($gender instanceof Gender) {
            $query->where('gender', $gender);
        }

        if ($request->filled('age') && is_numeric($request->input('age'))) {
            $age = $request->integer('age');

            $query->whereDate('date_of_birth', '<=', now()->subYears($age)->toDateString())
                ->whereDate('date_of_birth', '>', now()->subYears($age + 1)->toDateString());
        }
    }

    /**
     * Sort by a known column only, so a request cannot choose an unexpected field.
     *
     * @param  Builder<Learner>  $query
     */
    protected function applyLearnerSort(Builder $query, string $sort, string $direction): void
    {
        if ($sort === 'age') {
            $query->orderBy('date_of_birth', $direction === 'asc' ? 'desc' : 'asc');
        } elseif ($sort === 'class_type') {
            $query->orderBy($this->currentApplicationValueQuery('school_classes.sort_order'), $direction)
                ->orderBy($this->currentApplicationValueQuery('school_classes.name'), $direction);
        } else {
            $query->orderBy($sort, $direction);
        }

        if ($sort !== 'surname') {
            $query->orderBy('surname');
        }

        if ($sort !== 'first_names') {
            $query->orderBy('first_names');
        }
    }

    protected function learnerSortColumn(string $sort): string
    {
        return in_array($sort, $this->learnerSortableColumns(), true) ? $sort : 'surname';
    }

    /**
     * @return list<string>
     */
    protected function learnerSortableColumns(): array
    {
        return ['student_number', 'first_names', 'surname', 'date_of_birth', 'age', 'gender', 'class_type'];
    }

    protected function learnerSortDirection(Request $request): string
    {
        return $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';
    }

    /**
     * Read one value from the learner's current application, then the latest year on file.
     *
     * @return Builder<Application>
     */
    protected function currentApplicationValueQuery(string $column): Builder
    {
        return Application::query()
            ->select($column)
            ->join('academic_years', 'academic_years.id', '=', 'applications.academic_year_id')
            ->join('school_classes', 'school_classes.id', '=', 'applications.school_class_id')
            ->whereColumn('applications.learner_id', 'learners.id')
            ->whereNull('applications.archived_at')
            ->orderByDesc('academic_years.is_current')
            ->orderByDesc('academic_years.name')
            ->limit(1);
    }

    /**
     * Store a new passport photo and remove the previous file when one exists.
     */
    protected function storePassportPhoto(Learner $learner, UploadedFile $photo): string
    {
        $storedPath = $photo->store('learners/'.$learner->id, 'local');

        if ($storedPath === false) {
            throw new RuntimeException('The passport photo could not be stored.');
        }

        $existingPath = $learner->passport_photo_path;

        if (filled($existingPath) && $existingPath !== $storedPath) {
            Storage::disk('local')->delete($existingPath);
        }

        return $storedPath;
    }

    /**
     * @param  Collection<int, Learner>  $learners
     */
    protected function csv(Collection $learners): StreamedResponse
    {
        return response()->streamDownload(function () use ($learners): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Student number', 'Name(s)', 'Surname', 'Date of birth', 'Age', 'Gender', 'Class type']);

            foreach ($learners as $learner) {
                fputcsv($handle, [
                    $learner->student_number ?? '',
                    $learner->first_names,
                    $learner->surname,
                    $learner->date_of_birth?->toDateString() ?? '',
                    $learner->age ?? '-',
                    $learner->gender?->getLabel() ?? '',
                    $learner->currentApplication()?->schoolClass?->name ?: '-',
                ]);
            }

            fclose($handle);
        }, 'learners.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
