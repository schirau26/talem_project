<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSchoolClassRequest;
use App\Http\Requests\UpdateSchoolClassRequest;
use App\Models\SchoolClass;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SchoolClass::class);

        $schoolClasses = SchoolClass::query()
            ->when($request->filled('search'), function ($query) use ($request): void {
                $query->where('name', 'like', '%'.$request->string('search')->toString().'%');
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.school-classes.index', [
            'schoolClasses' => $schoolClasses,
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

    public function show(SchoolClass $schoolClass): View
    {
        $this->authorize('view', $schoolClass);

        return view('admin.school-classes.show', [
            'schoolClass' => $schoolClass,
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
}
