<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Models\AcademicYear;
use App\Models\Teacher;
use App\Support\TableSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeacherController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Teacher::class);

        $tableSort = TableSort::fromRequest(
            $request,
            ['first_names', 'surname', 'email', 'phone', 'is_active'],
            'surname',
        );

        $teachers = Teacher::query()
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();

                $query->where(function ($query) use ($search): void {
                    $query->where('first_names', 'like', '%'.$search.'%')
                        ->orWhere('surname', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhere('id_number', 'like', '%'.$search.'%');
                });
            })
            ->orderBy($tableSort['sort'], $tableSort['direction'])
            ->orderBy('first_names')
            ->paginate(10)
            ->withQueryString();

        return view('admin.teachers.index', [
            'teachers' => $teachers,
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Teacher::class);

        return view('admin.teachers.create');
    }

    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        $teacher = Teacher::query()->create($this->teacherAttributes($request->validated()));
        $this->storeUploadedFiles($request, $teacher);

        return redirect()
            ->route('admin.teachers.show', $teacher)
            ->with('status', 'Teacher created.');
    }

    public function show(Teacher $teacher): View
    {
        $this->authorize('view', $teacher);

        $currentYear = AcademicYear::query()->where('is_current', true)->first();
        $assignedClasses = $currentYear === null
            ? collect()
            : $teacher->schoolClasses()
                ->wherePivot('academic_year_id', $currentYear->id)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

        return view('admin.teachers.show', [
            'teacher' => $teacher,
            'currentYear' => $currentYear,
            'assignedClasses' => $assignedClasses,
        ]);
    }

    public function edit(Teacher $teacher): View
    {
        $this->authorize('update', $teacher);

        return view('admin.teachers.edit', [
            'teacher' => $teacher,
        ]);
    }

    public function update(UpdateTeacherRequest $request, Teacher $teacher): RedirectResponse
    {
        $teacher->update($this->teacherAttributes($request->validated()));
        $this->storeUploadedFiles($request, $teacher);

        return redirect()
            ->route('admin.teachers.show', $teacher)
            ->with('status', 'Teacher updated.');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $this->authorize('delete', $teacher);

        if ($teacher->schoolClasses()->exists()) {
            return back()->withErrors([
                'teacher' => 'This teacher cannot be deleted while class assignments still use them.',
            ]);
        }

        $this->deleteStoredFiles($teacher);
        $teacher->delete();

        return redirect()
            ->route('admin.teachers.index')
            ->with('status', 'Teacher deleted.');
    }

    public function profilePhoto(Teacher $teacher): StreamedResponse
    {
        $this->authorize('view', $teacher);

        $path = $teacher->profile_photo_path;

        abort_if(blank($path) || Storage::disk('local')->missing($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function downloadIdDocument(Teacher $teacher): StreamedResponse
    {
        return $this->downloadDocument(
            $teacher,
            $teacher->id_document_path,
            $teacher->full_name.'-id-document',
        );
    }

    public function downloadQualificationDocument(Teacher $teacher): StreamedResponse
    {
        return $this->downloadDocument(
            $teacher,
            $teacher->qualification_document_path,
            $teacher->full_name.'-qualification-document',
        );
    }

    /**
     * Keep uploaded files out of the teacher row until they are stored.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function teacherAttributes(array $validated): array
    {
        return Arr::except($validated, [
            'profile_photo',
            'id_document',
            'qualification_document',
        ]);
    }

    protected function storeUploadedFiles(StoreTeacherRequest $request, Teacher $teacher): void
    {
        $updates = [];

        $photo = $request->file('profile_photo');

        if ($photo instanceof UploadedFile) {
            $updates['profile_photo_path'] = $this->storeTeacherFile($teacher, $photo, $teacher->profile_photo_path);
        }

        $idDocument = $request->file('id_document');

        if ($idDocument instanceof UploadedFile) {
            $updates['id_document_path'] = $this->storeTeacherFile($teacher, $idDocument, $teacher->id_document_path);
        }

        $qualificationDocument = $request->file('qualification_document');

        if ($qualificationDocument instanceof UploadedFile) {
            $updates['qualification_document_path'] = $this->storeTeacherFile(
                $teacher,
                $qualificationDocument,
                $teacher->qualification_document_path,
            );
        }

        if ($updates !== []) {
            $teacher->update($updates);
        }
    }

    /**
     * Store a new teacher file and remove the previous file when one exists.
     */
    protected function storeTeacherFile(Teacher $teacher, UploadedFile $file, ?string $existingPath): string
    {
        $storedPath = $file->store('teachers/'.$teacher->id, 'local');

        if ($storedPath === false) {
            throw new RuntimeException('The teacher file could not be stored.');
        }

        if (filled($existingPath) && $existingPath !== $storedPath) {
            Storage::disk('local')->delete($existingPath);
        }

        return $storedPath;
    }

    protected function downloadDocument(Teacher $teacher, ?string $path, string $downloadName): StreamedResponse
    {
        $this->authorize('view', $teacher);

        abort_if(blank($path) || Storage::disk('local')->missing($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download(
            $path,
            filled($extension) ? $downloadName.'.'.$extension : $downloadName,
        );
    }

    protected function deleteStoredFiles(Teacher $teacher): void
    {
        $paths = array_values(array_filter([
            $teacher->profile_photo_path,
            $teacher->id_document_path,
            $teacher->qualification_document_path,
        ]));

        if ($paths !== []) {
            Storage::disk('local')->delete($paths);
        }
    }
}
