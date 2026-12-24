<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLearnerRequest;
use App\Models\Learner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LearnerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Learner::class);

        $learners = Learner::query()
            ->with(['invoices.allocations.payment', 'payments'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();

                $query->where(function ($query) use ($search): void {
                    $query->where('first_names', 'like', '%'.$search.'%')
                        ->orWhere('surname', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('surname')
            ->orderBy('first_names')
            ->paginate(10)
            ->withQueryString();

        return view('admin.learners.index', [
            'learners' => $learners,
        ]);
    }

    public function show(Learner $learner): View
    {
        $this->authorize('view', $learner);

        $learner->load([
            'guardians',
            'applications.academicYear',
            'applications.schoolClass',
            'invoices.allocations.payment',
            'invoices.academicYear',
            'payments.guardian',
            'learnerEnrolmentItems.enrolmentItem',
            'learnerEnrolmentItems.academicYear',
            'learnerEnrolmentItems.application',
        ]);

        return view('admin.learners.show', [
            'learner' => $learner,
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

    public function update(UpdateLearnerRequest $request, Learner $learner): RedirectResponse
    {
        $learner->update($request->validated());

        return redirect()
            ->route('admin.learners.show', $learner)
            ->with('status', 'Learner updated.');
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
}
