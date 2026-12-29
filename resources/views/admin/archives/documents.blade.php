@extends('layouts.admin')

@section('title', 'Archived documents')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">Archived documents</h1>
        <p class="mt-1 text-sm text-navy/60">Download application forms, finance agreements, parent IDs, and birth certificates from archived years.</p>
    </div>

    <form method="GET" action="{{ route('admin.archives.documents.index') }}" class="mb-4 grid gap-3 ui-panel md:grid-cols-3">
        <label class="flex flex-col gap-1 text-sm">
            <span>Learner</span>
            <select name="learner_id" class="ui-input">
                <option value="">All learners</option>
                @foreach ($learnerOptions as $learnerOption)
                    <option value="{{ $learnerOption->id }}" @selected((string) request('learner_id') === (string) $learnerOption->id)>{{ $learnerOption->filterLabel() }}</option>
                @endforeach
            </select>
        </label>
        <x-student-number-filter />
        <div class="flex flex-wrap items-end gap-3">
            <button type="submit" class="ui-btn-primary">Show documents</button>
            <a href="{{ route('admin.archives.documents.index') }}" class="ui-btn-secondary">Clear filters</a>
        </div>
    </form>

    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th class="px-4 py-3 font-medium">Application</th>
                    <th class="px-4 py-3 font-medium">Learner</th>
                    <th class="px-4 py-3 font-medium">Year</th>
                    <th class="px-4 py-3 font-medium">Application form</th>
                    <th class="px-4 py-3 font-medium">Finance agreement</th>
                    <th class="px-4 py-3 font-medium">Parent ID</th>
                    <th class="px-4 py-3 font-medium">Child birth certificate</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $application)
                    <tr
                        data-row-href="{{ route('admin.archives.applications.show', $application) }}"
                        tabindex="0"
                        aria-label="Open {{ $application->application_number }}"
                    >
                        <td class="px-4 py-3"><a href="{{ route('admin.archives.applications.show', $application) }}" class="ui-link">{{ $application->application_number }}</a></td>
                        <td class="px-4 py-3">{{ $application->learner?->filterLabel() }}</td>
                        <td class="px-4 py-3">{{ $application->academicYear?->name }}</td>
                        <td class="px-4 py-3">
                            @if (filled($application->application_form_path))
                                <a href="{{ route('admin.applications.documents.application-form', $application) }}" class="ui-link">Download PDF</a>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if (filled($application->financial_agreement_path))
                                <a href="{{ route('admin.applications.documents.financial-agreement', $application) }}" class="ui-link">Download PDF</a>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if (filled($application->parent_id_document_path))
                                <a href="{{ route('admin.applications.documents.parent-id', $application) }}" class="ui-link">Download</a>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if (filled($application->birth_certificate_path))
                                <a href="{{ route('admin.applications.documents.birth-certificate', $application) }}" class="ui-link">Download</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-navy/60">No archived documents found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $applications->links() }}</div>
@endsection
