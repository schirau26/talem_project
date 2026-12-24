<div class="grid gap-4 md:grid-cols-2">
    <label class="flex flex-col gap-1 text-sm">
        <span>Name(s)</span>
        <input type="text" name="first_names" value="{{ old('first_names', $guardian->first_names ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Surname</span>
        <input type="text" name="surname" value="{{ old('surname', $guardian->surname ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>ID number</span>
        <input type="text" name="id_number" value="{{ old('id_number', $guardian->id_number ?? '') }}" class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Cell number</span>
        <input type="text" name="cell_number" value="{{ old('cell_number', $guardian->cell_number ?? '') }}" class="ui-input">
    </label>
</div>
