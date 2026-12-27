<label class="flex flex-col gap-1 text-sm">
    <span>Student number</span>
    <input
        type="search"
        name="student_number"
        value="{{ request('student_number') }}"
        placeholder="NM001"
        class="ui-input"
        aria-label="Filter by student number"
    >
</label>
