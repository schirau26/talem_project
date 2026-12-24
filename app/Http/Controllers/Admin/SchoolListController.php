<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GenerateLearnerEnrolmentItems;
use App\Actions\UpdateLearnerEnrolmentItem;
use App\Enums\ApplicationStatus;
use App\Enums\EnrolmentItemKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLearnerEnrolmentItemRequest;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\LearnerEnrolmentItem;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolListController extends Controller
{
    public function index(Request $request, GenerateLearnerEnrolmentItems $generateLearnerEnrolmentItems): View
    {
        $this->authorize('viewAny', LearnerEnrolmentItem::class);

        $generateLearnerEnrolmentItems->ensureForEnrolledApplications();

        $filters = $this->validatedFilters($request);

        $applications = Application::query()
            ->with([
                'learner',
                'academicYear',
                'schoolClass',
                'learnerEnrolmentItems.enrolmentItem',
            ])
            ->where('status', ApplicationStatus::Enrolled)
            ->when($filters['academic_year_id'], fn (Builder $query, int $academicYearId) => $query->where('academic_year_id', $academicYearId))
            ->when($filters['school_class_id'], fn (Builder $query, int $schoolClassId) => $query->where('school_class_id', $schoolClassId))
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $search = $filters['search'];

                $query->whereHas('learner', function (Builder $query) use ($search): void {
                    $query->where('first_names', 'like', '%'.$search.'%')
                        ->orWhere('surname', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['completion'] === 'incomplete', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->whereDoesntHave('learnerEnrolmentItems')
                        ->orWhereHas('learnerEnrolmentItems', fn (Builder $query) => $query->outstanding());
                });
            })
            ->when($filters['completion'] === 'complete', function (Builder $query): void {
                $query->whereHas('learnerEnrolmentItems')
                    ->whereDoesntHave('learnerEnrolmentItems', fn (Builder $query) => $query->outstanding());
            })
            ->when($filters['missing'] === 'paid', function (Builder $query): void {
                $query->whereHas('learnerEnrolmentItems', function (Builder $query): void {
                    $query->outstanding()->whereHas('enrolmentItem', fn (Builder $query) => $query->where('kind', EnrolmentItemKind::Paid));
                });
            })
            ->when($filters['missing'] === 'received', function (Builder $query): void {
                $query->whereHas('learnerEnrolmentItems', function (Builder $query): void {
                    $query->outstanding()->whereHas('enrolmentItem', fn (Builder $query) => $query->where('kind', EnrolmentItemKind::Received));
                });
            })
            ->when($filters['missing'] === 'toiletries', function (Builder $query) use ($filters): void {
                $query->whereHas('learnerEnrolmentItems', function (Builder $query) use ($filters): void {
                    $query->outstanding()->whereHas('enrolmentItem', function (Builder $query) use ($filters): void {
                        $query->whereNotNull('term_number');

                        if ($filters['term_number'] !== null) {
                            $query->where('term_number', $filters['term_number']);
                        }
                    });
                });
            })
            ->join('learners', 'learners.id', '=', 'applications.learner_id')
            ->orderBy('learners.surname')
            ->orderBy('learners.first_names')
            ->orderBy('applications.id')
            ->select('applications.*')
            ->paginate(10)
            ->withQueryString();

        return view('admin.school-lists.index', [
            'applications' => $applications,
            'filters' => $filters,
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function show(Application $application, GenerateLearnerEnrolmentItems $generateLearnerEnrolmentItems): View
    {
        $this->authorize('viewAny', LearnerEnrolmentItem::class);

        abort_unless($application->status === ApplicationStatus::Enrolled, 404);

        $generateLearnerEnrolmentItems->handle($application);

        $application->load([
            'learner',
            'academicYear',
            'schoolClass',
            'learnerEnrolmentItems.enrolmentItem',
            'learnerEnrolmentItems.recordedBy',
        ]);

        $items = $application->learnerEnrolmentItems
            ->sortBy(fn (LearnerEnrolmentItem $item): int => $item->enrolmentItem?->sort_order ?? 0)
            ->values();

        return view('admin.school-lists.show', [
            'application' => $application,
            'items' => $items,
            'doneCount' => $items->filter(fn (LearnerEnrolmentItem $item): bool => $item->status?->isComplete() ?? false)->count(),
            'totalCount' => $items->count(),
        ]);
    }

    public function update(
        UpdateLearnerEnrolmentItemRequest $request,
        LearnerEnrolmentItem $learnerEnrolmentItem,
        UpdateLearnerEnrolmentItem $updateLearnerEnrolmentItem,
    ): RedirectResponse {
        $updateLearnerEnrolmentItem->handle(
            $learnerEnrolmentItem,
            $request->validated(),
            $request->user(),
        );

        return redirect()
            ->route('admin.school-lists.show', $learnerEnrolmentItem->application_id)
            ->with('status', 'School list item updated.');
    }

    /**
     * @return array{
     *     academic_year_id: int|null,
     *     school_class_id: int|null,
     *     search: string,
     *     completion: string,
     *     missing: string|null,
     *     term_number: int|null
     * }
     */
    protected function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'search' => ['nullable', 'string', 'max:255'],
            'completion' => ['nullable', 'in:incomplete,complete,all'],
            'missing' => ['nullable', 'in:paid,received,toiletries'],
            'term_number' => ['nullable', 'integer', 'in:1,2,3'],
        ]);

        return [
            'academic_year_id' => isset($validated['academic_year_id']) ? (int) $validated['academic_year_id'] : null,
            'school_class_id' => isset($validated['school_class_id']) ? (int) $validated['school_class_id'] : null,
            'search' => trim((string) ($validated['search'] ?? '')),
            'completion' => $validated['completion'] ?? 'incomplete',
            'missing' => $validated['missing'] ?? null,
            'term_number' => isset($validated['term_number']) ? (int) $validated['term_number'] : null,
        ];
    }
}
