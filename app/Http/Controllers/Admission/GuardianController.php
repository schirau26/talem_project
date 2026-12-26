<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGuardianRequest;
use App\Models\Guardian;
use App\Support\LearnerAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuardianController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Guardian::class);

        $requestedSort = $request->string('sort')->toString();
        $sort = $this->guardianSortColumn($requestedSort);
        $direction = in_array($requestedSort, $this->guardianSortableColumns(), true)
            ? $this->guardianSortDirection($request)
            : 'asc';

        $guardians = Guardian::query()
            ->tap(fn (Builder $query) => $this->applyGuardianFilters($query, $request))
            ->tap(fn (Builder $query) => $this->applyGuardianSort($query, $sort, $direction))
            ->paginate(10)
            ->withQueryString();

        return view('admin.guardians.index', [
            'guardians' => $guardians,
            'guardianOptions' => Guardian::query()->orderBy('surname')->orderBy('first_names')->get(),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function show(Guardian $guardian): View
    {
        $this->authorize('view', $guardian);

        $guardian->load([
            'learners.applications.academicYear',
            'learners.applications.schoolClass',
            'learners.invoices.allocations.payment',
            'learners.invoices.academicYear',
            'learners.payments',
            'payments.learner',
        ]);

        return view('admin.guardians.show', [
            'guardian' => $guardian,
            'familyBalance' => LearnerAccount::familyBalance($guardian->learners),
        ]);
    }

    public function edit(Guardian $guardian): View
    {
        $this->authorize('update', $guardian);

        return view('admin.guardians.edit', [
            'guardian' => $guardian,
        ]);
    }

    public function update(UpdateGuardianRequest $request, Guardian $guardian): RedirectResponse
    {
        $guardian->update($request->validated());

        return redirect()
            ->route('admin.guardians.show', $guardian)
            ->with('status', 'Guardian updated.');
    }

    public function destroy(Guardian $guardian): RedirectResponse
    {
        $this->authorize('delete', $guardian);

        if ($guardian->learners()->exists()) {
            return redirect()
                ->route('admin.guardians.show', $guardian)
                ->withErrors([
                    'guardian' => 'Delete the application to remove this parent. A parent can only be removed when they have no other child.',
                ]);
        }

        $guardian->delete();

        return redirect()
            ->route('admin.guardians.index')
            ->with('status', 'Guardian deleted.');
    }

    /**
     * Limit the guardians table by the selected guardian and each column filter.
     *
     * @param  Builder<Guardian>  $query
     */
    protected function applyGuardianFilters(Builder $query, Request $request): void
    {
        $query
            ->when($request->filled('guardian_id'), fn (Builder $query) => $query->where('id', $request->integer('guardian_id')))
            ->when($request->filled('first_names'), fn (Builder $query) => $query->where('first_names', 'like', '%'.$request->string('first_names')->toString().'%'))
            ->when($request->filled('surname'), fn (Builder $query) => $query->where('surname', 'like', '%'.$request->string('surname')->toString().'%'))
            ->when($request->filled('cell_number'), fn (Builder $query) => $query->where('cell_number', 'like', '%'.$request->string('cell_number')->toString().'%'));
    }

    /**
     * Sort by a known column only, so a request cannot choose an unexpected field.
     *
     * @param  Builder<Guardian>  $query
     */
    protected function applyGuardianSort(Builder $query, string $sort, string $direction): void
    {
        $query->orderBy($sort, $direction);

        if ($sort !== 'surname') {
            $query->orderBy('surname');
        }

        if ($sort !== 'first_names') {
            $query->orderBy('first_names');
        }
    }

    protected function guardianSortColumn(string $sort): string
    {
        return in_array($sort, $this->guardianSortableColumns(), true) ? $sort : 'surname';
    }

    /**
     * @return list<string>
     */
    protected function guardianSortableColumns(): array
    {
        return ['first_names', 'surname', 'cell_number'];
    }

    protected function guardianSortDirection(Request $request): string
    {
        return $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';
    }
}
