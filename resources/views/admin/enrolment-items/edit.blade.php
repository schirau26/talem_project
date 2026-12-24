@extends('layouts.admin')

@section('title', 'Edit list item')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Edit {{ $enrolmentItem->name }}</h1>
    <form method="POST" action="{{ route('admin.enrolment-items.update', $enrolmentItem) }}" class="ui-panel">
        @csrf
        @method('PUT')
        <div class="grid gap-4 md:grid-cols-2">
            <label class="flex flex-col gap-1 text-sm">
                <span>Name</span>
                <input type="text" name="name" value="{{ old('name', $enrolmentItem->name) }}" required class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Type</span>
                <input type="text" value="{{ $enrolmentItem->kind?->getLabel() }}" disabled class="ui-input bg-navy/5">
            </label>
            @if ($enrolmentItem->kind?->value === 'paid')
                <label class="flex flex-col gap-1 text-sm">
                    <span>Amount</span>
                    <input type="number" step="0.01" min="0" name="amount" value="{{ old('amount', $enrolmentItem->amount) }}" required class="ui-input">
                </label>
                <label class="flex flex-col gap-1 text-sm">
                    <span>Re-registration amount</span>
                    <input type="number" step="0.01" min="0" name="reregistration_amount" value="{{ old('reregistration_amount', $enrolmentItem->reregistration_amount) }}" class="ui-input">
                </label>
            @endif
            <label class="flex flex-col gap-1 text-sm md:col-span-2">
                <span>Description</span>
                <input type="text" name="description" value="{{ old('description', $enrolmentItem->description) }}" class="ui-input">
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $enrolmentItem->is_active))>
                <span>Active</span>
            </label>
        </div>
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Save changes</button>
            <a href="{{ route('admin.enrolment-items.index') }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
