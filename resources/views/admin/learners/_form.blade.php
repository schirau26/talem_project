<div class="grid gap-4 md:grid-cols-2">
    <label class="flex flex-col gap-1 text-sm">
        <span>Name(s)</span>
        <input type="text" name="first_names" value="{{ old('first_names', $learner->first_names ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Surname</span>
        <input type="text" name="surname" value="{{ old('surname', $learner->surname ?? '') }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Date of birth</span>
        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', isset($learner) ? $learner->date_of_birth?->toDateString() : '') }}" max="{{ now()->toDateString() }}" required class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Gender</span>
        <select name="gender" required class="ui-input">
            <option value="">Select an option</option>
            @foreach ($genders as $gender)
                <option value="{{ $gender->value }}" @selected(old('gender', isset($learner) ? $learner->gender?->value : '') === $gender->value)>{{ $gender->getLabel() }}</option>
            @endforeach
        </select>
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Nationality</span>
        <input type="text" name="nationality" value="{{ old('nationality', $learner->nationality ?? '') }}" class="ui-input">
    </label>
    <label class="flex flex-col gap-1 text-sm">
        <span>Home language</span>
        <input type="text" name="home_language" value="{{ old('home_language', $learner->home_language ?? '') }}" class="ui-input">
    </label>
</div>
