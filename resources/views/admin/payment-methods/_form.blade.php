@php
    $paymentMethod = $paymentMethod ?? null;
@endphp

<div class="grid gap-4 md:grid-cols-2">
    <label class="flex flex-col gap-1 text-sm">
        <span>Name</span>
        <input type="text" name="name" value="{{ old('name', $paymentMethod->name ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Sort order</span>
        <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $paymentMethod->sort_order ?? 0) }}" required class="ui-input">
    </label>
    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="requires_reference" value="0">
        <input type="checkbox" name="requires_reference" value="1" @checked(old('requires_reference', $paymentMethod->requires_reference ?? false))>
        <span>Reference required</span>
    </label>
    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $paymentMethod->is_active ?? true))>
        <span>Active</span>
    </label>
</div>
