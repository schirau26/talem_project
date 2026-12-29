<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeleteEnrolmentItem;
use App\Actions\GenerateLearnerEnrolmentItems;
use App\Enums\EnrolmentItemKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnrolmentItemRequest;
use App\Http\Requests\UpdateEnrolmentItemRequest;
use App\Models\EnrolmentItem;
use App\Models\SchoolClass;
use App\Support\TableCollectionSort;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EnrolmentItemController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', EnrolmentItem::class);

        $tableSort = TableSort::fromRequest(
            $request,
            ['item', 'description', 'applies_to'],
            'item',
        );

        $enrolmentItems = EnrolmentItem::query()
            ->with('schoolClass')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($request->filled('sort')) {
            $enrolmentItems = TableCollectionSort::by(
                $enrolmentItems,
                $tableSort['direction'],
                function (EnrolmentItem $enrolmentItem) use ($tableSort): string {
                    return match ($tableSort['sort']) {
                        'description' => (string) ($enrolmentItem->description ?? ''),
                        'applies_to' => $enrolmentItem->appliesToLabel(),
                        default => (string) $enrolmentItem->name,
                    };
                },
            );
        }

        return view('admin.enrolment-items.index', [
            'enrolmentItems' => $enrolmentItems,
            'sort' => $request->filled('sort') ? $tableSort['sort'] : '',
            'direction' => $tableSort['direction'],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', EnrolmentItem::class);

        return view('admin.enrolment-items.create', [
            'schoolClasses' => $this->schoolClasses(),
        ]);
    }

    public function store(
        StoreEnrolmentItemRequest $request,
        GenerateLearnerEnrolmentItems $generateLearnerEnrolmentItems,
    ): RedirectResponse {
        $enrolmentItem = EnrolmentItem::query()->create([
            'code' => EnrolmentItem::uniqueCodeFromName($request->string('name')->toString()),
            'name' => $request->string('name')->toString(),
            'kind' => EnrolmentItemKind::Received,
            'amount' => null,
            'reregistration_amount' => null,
            'description' => $request->validated('description'),
            'school_class_id' => $request->validated('school_class_id'),
            'sort_order' => ((int) EnrolmentItem::query()->max('sort_order')) + 1,
            'is_active' => true,
        ]);

        $generateLearnerEnrolmentItems->ensureForApplications();

        return redirect()
            ->route('admin.enrolment-items.show', $enrolmentItem)
            ->with('status', 'List item created.');
    }

    public function show(EnrolmentItem $enrolmentItem): View
    {
        abort_unless($enrolmentItem->is_active, 404);

        $this->authorize('view', $enrolmentItem);

        $enrolmentItem->load('schoolClass');

        return view('admin.enrolment-items.show', [
            'enrolmentItem' => $enrolmentItem,
        ]);
    }

    public function edit(EnrolmentItem $enrolmentItem): View
    {
        abort_unless($enrolmentItem->is_active, 404);

        $this->authorize('update', $enrolmentItem);

        return view('admin.enrolment-items.edit', [
            'enrolmentItem' => $enrolmentItem,
            'schoolClasses' => $this->schoolClasses(),
        ]);
    }

    public function update(
        UpdateEnrolmentItemRequest $request,
        EnrolmentItem $enrolmentItem,
        GenerateLearnerEnrolmentItems $generateLearnerEnrolmentItems,
    ): RedirectResponse {
        abort_unless($enrolmentItem->is_active, 404);

        $enrolmentItem->update($request->safe()->only([
            'name',
            'description',
            'school_class_id',
        ]));

        $generateLearnerEnrolmentItems->ensureForApplications();

        return redirect()
            ->route('admin.enrolment-items.show', $enrolmentItem)
            ->with('status', 'List item updated.');
    }

    public function destroy(EnrolmentItem $enrolmentItem, DeleteEnrolmentItem $deleteEnrolmentItem): RedirectResponse
    {
        abort_unless($enrolmentItem->is_active, 404);

        $this->authorize('delete', $enrolmentItem);

        try {
            $deleteEnrolmentItem->handle($enrolmentItem);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()
            ->route('admin.enrolment-items.index')
            ->with('status', 'List item deleted.');
    }

    /**
     * @return Collection<int, SchoolClass>
     */
    protected function schoolClasses(): Collection
    {
        return SchoolClass::query()->orderBy('sort_order')->orderBy('name')->get();
    }
}
