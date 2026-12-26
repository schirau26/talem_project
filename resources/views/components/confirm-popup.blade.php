<template data-confirm-popup-template>
    <div
        {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex items-center justify-center bg-navy/45 p-4']) }}
        data-confirm-popup
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="confirm-popup-title"
        aria-describedby="confirm-popup-message"
    >
        <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-line bg-white shadow-lg">
            <div class="flex items-start justify-between gap-4 px-5 pt-5">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 text-brand-red">
                        <x-icon name="exclaim" class="h-6 w-6" />
                    </span>
                    <div>
                        <h2 id="confirm-popup-title" class="font-display text-lg font-bold text-navy">Please confirm</h2>
                        <p id="confirm-popup-message" class="mt-2 text-sm text-navy/80" data-confirm-popup-message></p>
                    </div>
                </div>
                <button type="button" class="rounded-lg p-1 text-navy/50 transition hover:bg-navy/5 hover:text-navy" data-confirm-popup-cancel aria-label="Cancel">
                    <x-icon name="close" class="h-4 w-4" />
                </button>
            </div>
            <div class="mt-5 flex justify-end gap-3 px-5 pb-5">
                <button type="button" class="ui-btn-secondary" data-confirm-popup-cancel>Cancel</button>
                <button type="button" class="ui-btn-danger" data-confirm-popup-accept>Continue</button>
            </div>
        </div>
    </div>
</template>
