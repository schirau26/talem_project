<div class="grid gap-4 md:grid-cols-2">
    <label class="flex flex-col gap-1 text-sm">
        <span>Name</span>
        <input type="text" name="name" value="{{ old('name', $schoolClass->name ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Sort order</span>
        <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $schoolClass->sort_order ?? 0) }}" required class="ui-input">
    </label>
</div>
