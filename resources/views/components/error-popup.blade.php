@php
    $messages = collect($errors->all());

    if (filled(session('error'))) {
        $messages->prepend(session('error'));
    }

    $messages = $messages->unique()->values();
@endphp

<template data-error-popup-template>
    <div
        {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex items-center justify-center bg-navy/45 p-4']) }}
        data-error-popup
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="error-popup-title"
    >
        <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-line bg-white shadow-lg">
            <div class="flex items-start justify-between gap-4 px-5 pt-5">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 text-brand-red">
                        <x-icon name="exclaim" class="h-6 w-6" />
                    </span>
                    <div>
                        <h2 id="error-popup-title" class="font-display text-lg font-bold text-navy">Please check this</h2>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-navy/80" data-error-popup-messages></ul>
                    </div>
                </div>
                <button type="button" class="rounded-lg p-1 text-navy/50 transition hover:bg-navy/5 hover:text-navy" data-error-popup-close aria-label="Close error message">
                    <x-icon name="close" class="h-4 w-4" />
                </button>
            </div>
            <div class="mt-5 h-1.5 w-full bg-brand-red/15" aria-hidden="true">
                <div class="error-popup-bar h-full bg-brand-red" data-error-popup-bar></div>
            </div>
        </div>
    </div>
</template>

@if ($messages->isNotEmpty())
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-navy/45 p-4"
        data-error-popup
        data-error-popup-open
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="error-popup-title"
    >
        <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-line bg-white shadow-lg">
            <div class="flex items-start justify-between gap-4 px-5 pt-5">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 text-brand-red">
                        <x-icon name="exclaim" class="h-6 w-6" />
                    </span>
                    <div>
                        <h2 id="error-popup-title" class="font-display text-lg font-bold text-navy">Please check this</h2>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-navy/80" data-error-popup-messages>
                            @foreach ($messages as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <button type="button" class="rounded-lg p-1 text-navy/50 transition hover:bg-navy/5 hover:text-navy" data-error-popup-close aria-label="Close error message">
                    <x-icon name="close" class="h-4 w-4" />
                </button>
            </div>
            <div class="mt-5 h-1.5 w-full bg-brand-red/15" aria-hidden="true">
                <div class="error-popup-bar h-full bg-brand-red" data-error-popup-bar></div>
            </div>
        </div>
    </div>
@endif
