<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GenerateLearnerEnrolmentItems;
use App\Actions\UpdateLearnerEnrolmentItem;
use App\Enums\EnrolmentItemKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLearnerEnrolmentItemRequest;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\LearnerEnrolmentItem;
use App\Models\SchoolClass;
use App\Support\TableCollectionSort;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SchoolListController extends Controller
{
    public function index(Request $request, GenerateLearnerEnrolmentItems $generateLearnerEnrolmentItems): View
    {
        $this->authorize('viewAny', LearnerEnrolmentItem::class);

        $generateLearnerEnrolmentItems->ensureForApplications();

        $filters = $this->validatedFilters($request);
        $tableSort = TableSort::fromRequest(
            $request,
            ['learner', 'school_class', 'academic_year', 'progress', 'outstanding'],
            'learner',
        );

        $applications = Application::query()
            ->active()
            ->with([
                'learner',
                'academicYear',
                'schoolClass',
                'learnerEnrolmentItems' => fn ($query) => $query->forCurrentCatalog()->with('enrolmentItem'),
            ])
            ->when($filters['academic_year_id'], fn (Builder $query, int $academicYearId) => $query->where('academic_year_id', $academicYearId))
            ->when($filters['school_class_id'], fn (Builder $query, int $schoolClassId) => $query->where('school_class_id', $schoolClassId))
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $search = $filters['search'];

                $query->whereHas('learner', function (Builder $query) use ($search): void {
                    $query->where('first_names', 'like', '%'.$search.'%')
                        ->orWhere('surname', 'like', '%'.$search.'%')
                        ->orWhere('student_number', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['completion'] === 'incomplete', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->whereDoesntHave('learnerEnrolmentItems', fn (Builder $query) => $query->forCurrentCatalog())
                        ->orWhereHas('learnerEnrolmentItems', fn (Builder $query) => $query->forCurrentCatalog()->outstanding());
                });
            })
            ->when($filters['completion'] === 'complete', function (Builder $query): void {
                $query->whereHas('learnerEnrolmentItems', fn (Builder $query) => $query->forCurrentCatalog())
                    ->whereDoesntHave('learnerEnrolmentItems', fn (Builder $query) => $query->forCurrentCatalog()->outstanding());
            })
            ->when($filters['missing'] === 'paid', function (Builder $query): void {
                $query->whereHas('learnerEnrolmentItems', function (Builder $query): void {
                    $query->forCurrentCatalog()->outstanding()->whereHas('enrolmentItem', fn (Builder $query) => $query->where('kind', EnrolmentItemKind::Paid));
                });
            })
            ->when($filters['missing'] === 'received', function (Builder $query): void {
                $query->whereHas('learnerEnrolmentItems', function (Builder $query): void {
                    $query->forCurrentCatalog()->outstanding()->whereHas('enrolmentItem', fn (Builder $query) => $query->where('kind', EnrolmentItemKind::Received));
                });
            })
            ->when($filters['missing'] === 'toiletries', function (Builder $query) use ($filters): void {
                $query->whereHas('learnerEnrolmentItems', function (Builder $query) use ($filters): void {
                    $query->forCurrentCatalog()->outstanding()->whereHas('enrolmentItem', function (Builder $query) use ($filters): void {
                        $query->where('is_active', true)->whereNotNull('term_number');

                        if ($filters['term_number'] !== null) {
                            $query->where('term_number', $filters['term_number']);
                        }
                    });
                });
            })
            ->get();

        $applications = $this->sortSchoolLists($applications, $tableSort['sort'], $tableSort['direction']);

        return view('admin.school-lists.index', [
            'applications' => $this->paginate($applications, $request),
            'filters' => $filters,
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
        ]);
    }

    public function show(Request $request, Application $application, GenerateLearnerEnrolmentItems $generateLearnerEnrolmentItems): View
    {
        abort_if($application->isArchived(), 404);

        $this->authorize('viewAny', LearnerEnrolmentItem::class);

        $generateLearnerEnrolmentItems->handle($application);

        $application->load([
            'learner',
            'academicYear',
            'schoolClass',
            'learnerEnrolmentItems' => fn ($query) => $query->forCurrentCatalog()->with(['enrolmentItem', 'recordedBy']),
        ]);

        $tableSort = TableSort::fromRequest($request, ['item', 'type', 'status'], 'item');
        $items = $this->sortSchoolListItems($application->learnerEnrolmentItems, $tableSort['sort'], $tableSort['direction']);

        return view('admin.school-lists.show', [
            'application' => $application,
            'items' => $items,
            'doneCount' => $items->filter(fn (LearnerEnrolmentItem $item): bool => $item->status?->isComplete() ?? false)->count(),
            'totalCount' => $items->count(),
            'sort' => $request->filled('sort') ? $tableSort['sort'] : '',
            'direction' => $tableSort['direction'],
        ]);
    }

    public function update(
        UpdateLearnerEnrolmentItemRequest $request,
        LearnerEnrolmentItem $learnerEnrolmentItem,
        UpdateLearnerEnrolmentItem $updateLearnerEnrolmentItem,
    ): RedirectResponse {
        abort_if($learnerEnrolmentItem->isArchived(), 404);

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
            'missing' => ['nullable', 'in:toiletries'],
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

    /**
     * @param  Collection<int, Application>  $applications
     * @return Collection<int, Application>
     */
    protected function sortSchoolLists(Collection $applications, string $sort, string $direction): Collection
    {
        return TableCollectionSort::by($applications, $direction, function (Application $application) use ($sort): string {
            $items = $application->learnerEnrolmentItems;
            $doneCount = $items->filter(fn (LearnerEnrolmentItem $item): bool => $item->status?->isComplete() ?? false)->count();
            $missingCount = $items->filter(fn (LearnerEnrolmentItem $item): bool => $item->isOutstanding())->count();

            return match ($sort) {
                'school_class' => (string) ($application->schoolClass?->name ?? ''),
                'academic_year' => (string) ($application->academicYear?->name ?? ''),
                'progress' => str_pad((string) $doneCount, 5, '0', STR_PAD_LEFT).'|'.str_pad((string) $items->count(), 5, '0', STR_PAD_LEFT),
                'outstanding' => str_pad((string) $missingCount, 5, '0', STR_PAD_LEFT),
                default => (string) ($application->learner?->surname ?? '').' '.(string) ($application->learner?->first_names ?? ''),
            };
        });
    }

    /**
     * @param  Collection<int, LearnerEnrolmentItem>  $items
     * @return Collection<int, LearnerEnrolmentItem>
     */
    protected function sortSchoolListItems(Collection $items, string $sort, string $direction): Collection
    {
        if ($sort === 'item' && $direction === 'asc' && ! request()->filled('sort')) {
            return $items
                ->sortBy(fn (LearnerEnrolmentItem $item): int => $item->enrolmentItem?->sort_order ?? 0)
                ->values();
        }

        return TableCollectionSort::by($items, $direction, function (LearnerEnrolmentItem $item) use ($sort): string {
            return match ($sort) {
                'type' => (string) ($item->enrolmentItem?->kind?->getLabel() ?? ''),
                'amount' => (string) ($item->amount ?? ''),
                'status' => (string) ($item->status?->getLabel() ?? ''),
                default => (string) ($item->enrolmentItem?->name ?? ''),
            };
        });
    }

    /**
     * @param  Collection<int, Application>  $applications
     * @return LengthAwarePaginator<int, Application>
     */
    protected function paginate(Collection $applications, Request $request): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 10;

        return (new LengthAwarePaginator(
            $applications->forPage($page, $perPage)->values(),
            $applications->count(),
            $perPage,
            $page,
            ['path' => $request->url()],
        ))->withQueryString();
    }
}
