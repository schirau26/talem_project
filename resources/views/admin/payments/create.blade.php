@extends('layouts.admin')

@section('title', 'Record payment')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Record payment</h1>

    @if ($selectedLearner)
        <section class="mb-6 ui-panel text-sm">
            <p class="font-medium">{{ $selectedLearner->filterLabel() }}</p>
            <p class="mt-1 text-navy/60">Balance: N$ {{ $selectedLearner->balance() }} · Arrears: N$ {{ $selectedLearner->arrearsAmount() }}</p>
        </section>
    @endif

    <form method="POST" action="{{ route('admin.payments.store') }}" class="ui-panel">
        @csrf
        <div class="grid gap-4 md:grid-cols-2">
            <label class="flex flex-col gap-1 text-sm">
                <span>Learner</span>
                <select name="learner_id" required class="ui-input">
                    <option value="">Select a learner</option>
                    @foreach ($learners as $learner)
                        <option value="{{ $learner->id }}" @selected((string) old('learner_id', $selectedLearner?->id) === (string) $learner->id)>{{ $learner->filterLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Guardian</span>
                <select name="guardian_id" class="ui-input">
                    <option value="">Optional</option>
                    @foreach (($selectedLearner?->guardians ?? $learners->flatMap->guardians->unique('id')) as $guardian)
                        <option value="{{ $guardian->id }}" @selected((string) old('guardian_id') === (string) $guardian->id)>{{ $guardian->full_name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Amount</span>
                <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Method</span>
                <select name="method" required class="ui-input">
                    @foreach ($methods as $method)
                        <option value="{{ $method->id }}" @selected((string) old('method', $methods->first()?->id) === (string) $method->id)>{{ $method->getLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Date received</span>
                <input type="date" name="paid_on" value="{{ old('paid_on', now()->toDateString()) }}" required class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Reference</span>
                <input type="text" name="reference" value="{{ old('reference') }}" class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm md:col-span-2">
                <span>Notes</span>
                <textarea name="notes" rows="3" class="ui-input">{{ old('notes') }}</textarea>
            </label>
        </div>
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Save payment</button>
            <a href="{{ route('admin.payments.index') }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
