@extends('layouts.admin')

@section('title', 'Class register')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold">Class register</h1>
        <p class="mt-1 text-sm text-navy/60">Download one Excel attendance register for a class, using the chosen term and 1 to 5 weeks.</p>
    </div>

    <form method="GET" action="{{ route('admin.class-register.index') }}" class="mb-4 grid gap-4 ui-panel md:grid-cols-2">
        <label class="flex flex-col gap-1 text-sm">
            <span>Class</span>
            <select name="school_class_id" class="ui-input" onchange="this.form.submit()">
                <option value="">Select class</option>
                @foreach ($schoolClasses as $schoolClass)
                    <option value="{{ $schoolClass->id }}" @selected((string) $selectedClassId === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span>Term</span>
            <select name="term_date_id" class="ui-input" onchange="this.form.submit()">
                <option value="">Select term</option>
                @foreach ($termDates as $termDate)
                    <option value="{{ $termDate->id }}" @selected((string) $selectedTermId === (string) $termDate->id)>{{ $termDate->registerLabel() }}</option>
                @endforeach
            </select>
        </label>
        <div class="md:col-span-2">
            <button type="submit" class="ui-btn-secondary">Show class teachers</button>
        </div>
    </form>

    <form method="GET" action="{{ route('admin.class-register.download') }}" class="grid gap-4 ui-panel md:grid-cols-2">
        <input type="hidden" name="school_class_id" value="{{ $selectedClassId }}">
        <input type="hidden" name="term_date_id" value="{{ $selectedTermId }}">

        <label class="flex flex-col gap-1 text-sm">
            <span>Class teacher</span>
            <select name="teacher_id" required class="ui-input" @disabled($teachers->isEmpty())>
                <option value="">Select teacher</option>
                @foreach ($teachers as $teacher)
                    <option value="{{ $teacher->id }}" @selected((string) old('teacher_id') === (string) $teacher->id)>{{ $teacher->full_name }}</option>
                @endforeach
            </select>
        </label>

        <label class="flex flex-col gap-1 text-sm">
            <span>Weeks</span>
            <select name="weeks" required class="ui-input">
                @foreach ([1, 2, 3, 4, 5] as $weekCount)
                    <option value="{{ $weekCount }}" @selected((string) old('weeks', '5') === (string) $weekCount)>{{ $weekCount }} {{ $weekCount === 1 ? 'week' : 'weeks' }}</option>
                @endforeach
            </select>
        </label>

        <fieldset class="md:col-span-2">
            <legend class="mb-2 text-sm">Start Monday</legend>
            <div class="flex flex-col gap-2 text-sm">
                <label class="flex items-center gap-2">
                    <input type="radio" name="monday_mode" value="auto" @checked(old('monday_mode', 'auto') === 'auto') data-monday-mode>
                    <span>Auto (next Monday {{ $nextMonday->format('j M Y') }})</span>
                </label>
                <label class="flex items-center gap-2">
                    <input type="radio" name="monday_mode" value="manual" @checked(old('monday_mode') === 'manual') data-monday-mode>
                    <span>Manual</span>
                </label>
            </div>
        </fieldset>

        <label class="flex flex-col gap-1 text-sm {{ old('monday_mode') === 'manual' ? '' : 'hidden' }}" data-manual-monday>
            <span>Monday date</span>
            <input type="date" name="starts_on" value="{{ old('starts_on') }}" class="ui-input">
        </label>

        <div class="md:col-span-2">
            <button type="submit" class="ui-btn-primary" @disabled($selectedClassId === null || $selectedTermId === null || $teachers->isEmpty())>Download Excel</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        const mondayModes = document.querySelectorAll('[data-monday-mode]');
        const manualMonday = document.querySelector('[data-manual-monday]');

        const syncMondayField = () => {
            const selected = document.querySelector('[data-monday-mode]:checked');
            const isManual = selected && selected.value === 'manual';

            if (! manualMonday) {
                return;
            }

            manualMonday.classList.toggle('hidden', ! isManual);
            const input = manualMonday.querySelector('input');

            if (input) {
                input.required = isManual;
            }
        };

        mondayModes.forEach((input) => input.addEventListener('change', syncMondayField));
        syncMondayField();
    </script>
@endpush
