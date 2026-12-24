<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGuardianRequest;
use App\Models\Guardian;
use App\Support\LearnerAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuardianController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Guardian::class);

        $guardians = Guardian::query()
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();

                $query->where(function ($query) use ($search): void {
                    $query->where('first_names', 'like', '%'.$search.'%')
                        ->orWhere('surname', 'like', '%'.$search.'%')
                        ->orWhere('cell_number', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('surname')
            ->orderBy('first_names')
            ->paginate(10)
            ->withQueryString();

        return view('admin.guardians.index', [
            'guardians' => $guardians,
        ]);
    }

    public function show(Guardian $guardian): View
    {
        $this->authorize('view', $guardian);

        $guardian->load([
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
}
