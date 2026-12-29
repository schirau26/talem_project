@php
    $form = $form ?? [];
    $isEditing = isset($application);
    $learners = $learners ?? collect();
    $guardians = $guardians ?? collect();
@endphp

<div class="flex flex-col gap-6">
    <section class="ui-panel">
        <h2 class="font-display text-lg font-bold">Learner information</h2>
        @unless ($isEditing)
            <div class="mt-4 flex flex-col gap-4">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_reregistration" value="1" data-reregistration-toggle @checked(old('is_reregistration', data_get($form, 'is_reregistration')))>
                    <span>Re-registration for an existing child</span>
                </label>
                <label class="flex flex-col gap-1 text-sm {{ old('is_reregistration', data_get($form, 'is_reregistration')) ? '' : 'hidden' }}" data-existing-learner-picker>
                    <span>Existing child</span>
                    <select name="learner[id]" data-existing-learner class="ui-input">
                        <option value="">Select a child</option>
                        @foreach ($learners as $learnerOption)
                            @php
                                $primaryGuardian = $learnerOption->guardians->first(fn ($guardian) => (bool) $guardian->pivot?->is_primary);
                                $secondaryGuardian = $learnerOption->guardians->first(fn ($guardian) => ! (bool) $guardian->pivot?->is_primary);
                            @endphp
                            <option
                                value="{{ $learnerOption->id }}"
                                data-first-names="{{ $learnerOption->first_names }}"
                                data-surname="{{ $learnerOption->surname }}"
                                data-date-of-birth="{{ $learnerOption->date_of_birth?->toDateString() }}"
                                data-gender="{{ $learnerOption->gender?->value }}"
                                data-nationality="{{ $learnerOption->nationality }}"
                                data-home-language="{{ $learnerOption->home_language }}"
                                data-primary-guardian-id="{{ $primaryGuardian?->id }}"
                                data-primary-relationship="{{ $primaryGuardian?->pivot?->relationship }}"
                                data-secondary-guardian-id="{{ $secondaryGuardian?->id }}"
                                data-secondary-relationship="{{ $secondaryGuardian?->pivot?->relationship }}"
                                @selected((string) old('learner.id', data_get($form, 'learner.id')) === (string) $learnerOption->id)
                            >
                                {{ $learnerOption->filterLabel() }} · {{ $learnerOption->date_of_birth?->format('M j, Y') }}
                            </option>
                        @endforeach
                    </select>
                </label>
            </div>
        @else
            <input type="hidden" name="learner[id]" value="{{ old('learner.id', data_get($form, 'learner.id')) }}">
        @endunless
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <label class="flex flex-col gap-1 text-sm">
                <span>Name(s)</span>
                <input type="text" name="learner[first_names]" value="{{ old('learner.first_names', data_get($form, 'learner.first_names')) }}" required class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Surname</span>
                <input type="text" name="learner[surname]" value="{{ old('learner.surname', data_get($form, 'learner.surname')) }}" required class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Date of birth</span>
                <input type="date" name="learner[date_of_birth]" value="{{ old('learner.date_of_birth', data_get($form, 'learner.date_of_birth')) }}" max="{{ now()->toDateString() }}" required class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Gender</span>
                <select name="learner[gender]" required class="ui-input">
                    <option value="">Select an option</option>
                    @foreach ($genders as $gender)
                        <option value="{{ $gender->value }}" @selected(old('learner.gender', data_get($form, 'learner.gender')) === $gender->value)>{{ $gender->getLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Nationality</span>
                <input type="text" name="learner[nationality]" value="{{ old('learner.nationality', data_get($form, 'learner.nationality')) }}" class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Home language</span>
                <input type="text" name="learner[home_language]" value="{{ old('learner.home_language', data_get($form, 'learner.home_language')) }}" class="ui-input">
            </label>
        </div>
    </section>

    <section class="ui-panel">
        <h2 class="font-display text-lg font-bold">First parent/guardian</h2>
        <p class="mt-1 text-sm text-navy/60">Create a new parent, or choose one who is already on file for another child.</p>
        <label class="mt-4 flex flex-col gap-1 text-sm">
            <span>Parent</span>
            <select name="primary_guardian[id]" data-existing-guardian="primary" class="ui-input">
                <option value="">Create a new parent</option>
                @foreach ($guardians as $guardianOption)
                    <option
                        value="{{ $guardianOption->id }}"
                        data-first-names="{{ $guardianOption->first_names }}"
                        data-surname="{{ $guardianOption->surname }}"
                        data-id-number="{{ $guardianOption->id_number }}"
                        data-cell-number="{{ $guardianOption->cell_number }}"
                        @selected((string) old('primary_guardian.id', data_get($form, 'primary_guardian.id')) === (string) $guardianOption->id)
                    >
                        {{ $guardianOption->full_name }}{{ $guardianOption->cell_number ? ' · '.$guardianOption->cell_number : '' }}
                    </option>
                @endforeach
            </select>
        </label>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <label class="flex flex-col gap-1 text-sm">
                <span>Name(s)</span>
                <input type="text" name="primary_guardian[first_names]" value="{{ old('primary_guardian.first_names', data_get($form, 'primary_guardian.first_names')) }}" required class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Surname</span>
                <input type="text" name="primary_guardian[surname]" value="{{ old('primary_guardian.surname', data_get($form, 'primary_guardian.surname')) }}" required class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>ID number</span>
                <input type="text" name="primary_guardian[id_number]" value="{{ old('primary_guardian.id_number', data_get($form, 'primary_guardian.id_number')) }}" class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Cell number</span>
                <input type="text" name="primary_guardian[cell_number]" value="{{ old('primary_guardian.cell_number', data_get($form, 'primary_guardian.cell_number')) }}" class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Relationship</span>
                <input type="text" name="primary_guardian[relationship]" value="{{ old('primary_guardian.relationship', data_get($form, 'primary_guardian.relationship')) }}" class="ui-input">
            </label>
        </div>
    </section>

    <section class="ui-panel">
        <h2 class="font-display text-lg font-bold">Second parent/guardian</h2>
        <p class="mt-1 text-sm text-navy/60">Optional. Leave blank if there is only one guardian.</p>
        <label class="mt-4 flex flex-col gap-1 text-sm">
            <span>Parent</span>
            <select name="secondary_guardian[id]" data-existing-guardian="secondary" class="ui-input">
                <option value="">Create a new parent, or leave blank</option>
                @foreach ($guardians as $guardianOption)
                    <option
                        value="{{ $guardianOption->id }}"
                        data-first-names="{{ $guardianOption->first_names }}"
                        data-surname="{{ $guardianOption->surname }}"
                        data-id-number="{{ $guardianOption->id_number }}"
                        data-cell-number="{{ $guardianOption->cell_number }}"
                        @selected((string) old('secondary_guardian.id', data_get($form, 'secondary_guardian.id')) === (string) $guardianOption->id)
                    >
                        {{ $guardianOption->full_name }}{{ $guardianOption->cell_number ? ' · '.$guardianOption->cell_number : '' }}
                    </option>
                @endforeach
            </select>
        </label>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <label class="flex flex-col gap-1 text-sm">
                <span>Name(s)</span>
                <input type="text" name="secondary_guardian[first_names]" value="{{ old('secondary_guardian.first_names', data_get($form, 'secondary_guardian.first_names')) }}" class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Surname</span>
                <input type="text" name="secondary_guardian[surname]" value="{{ old('secondary_guardian.surname', data_get($form, 'secondary_guardian.surname')) }}" class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>ID number</span>
                <input type="text" name="secondary_guardian[id_number]" value="{{ old('secondary_guardian.id_number', data_get($form, 'secondary_guardian.id_number')) }}" class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Cell number</span>
                <input type="text" name="secondary_guardian[cell_number]" value="{{ old('secondary_guardian.cell_number', data_get($form, 'secondary_guardian.cell_number')) }}" class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Relationship</span>
                <input type="text" name="secondary_guardian[relationship]" value="{{ old('secondary_guardian.relationship', data_get($form, 'secondary_guardian.relationship')) }}" class="ui-input">
            </label>
        </div>
    </section>

    <section class="ui-panel">
        <h2 class="font-display text-lg font-bold">Medical information</h2>
        <div class="mt-4 flex flex-col gap-4">
            <label class="flex flex-col gap-1 text-sm">
                <span>General condition and health of the child</span>
                <textarea name="health_condition" rows="3" class="ui-input">{{ old('health_condition', data_get($form, 'health_condition')) }}</textarea>
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="emergency_transport_allowed" value="1" @checked(old('emergency_transport_allowed', data_get($form, 'emergency_transport_allowed')))>
                <span>Permission to transport the child in an emergency</span>
            </label>
        </div>
    </section>

    <section class="ui-panel">
        <h2 class="font-display text-lg font-bold">Enrolment</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <label class="flex flex-col gap-1 text-sm">
                <span>Academic year</span>
                <select name="academic_year_id" required class="ui-input">
                    <option value="">Select an option</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}" @selected((string) old('academic_year_id', data_get($form, 'academic_year_id', $currentAcademicYearId)) === (string) $academicYear->id)>{{ $academicYear->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Class enrolment</span>
                <select name="school_class_id" required class="ui-input">
                    <option value="">Select an option</option>
                    @foreach ($schoolClasses as $schoolClass)
                        <option value="{{ $schoolClass->id }}" @selected((string) old('school_class_id', data_get($form, 'school_class_id')) === (string) $schoolClass->id)>{{ $schoolClass->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Beginning</span>
                <input type="date" name="starts_on" value="{{ old('starts_on', data_get($form, 'starts_on')) }}" class="ui-input">
            </label>
            @if ($isEditing)
                <label class="flex items-center gap-2 text-sm md:mt-6">
                    <input type="checkbox" name="is_reregistration" value="1" @checked(old('is_reregistration', data_get($form, 'is_reregistration')))>
                    <span>Re-registration</span>
                </label>
            @endif
        </div>
    </section>

    <section class="ui-panel">
        <h2 class="font-display text-lg font-bold">Financial agreement</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <label class="flex flex-col gap-1 text-sm">
                <span>Payment method</span>
                <select name="financial_agreement[payment_method]" required data-payment-method class="ui-input">
                    @foreach ($paymentMethods as $paymentMethod)
                        <option value="{{ $paymentMethod->value }}" data-amount="{{ $paymentMethod->defaultAmount() }}" @selected(old('financial_agreement.payment_method', data_get($form, 'financial_agreement.payment_method', 'monthly')) === $paymentMethod->value)>{{ $paymentMethod->getLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Amount</span>
                <input type="number" step="0.01" min="0" name="financial_agreement[amount_per_month]" value="{{ old('financial_agreement.amount_per_month', data_get($form, 'financial_agreement.amount_per_month', '500.00')) }}" required data-payment-amount class="ui-input">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Date of payment</span>
                <input type="date" name="financial_agreement[payment_starts_on]" value="{{ old('financial_agreement.payment_starts_on', data_get($form, 'financial_agreement.payment_starts_on')) }}" class="ui-input">
            </label>
        </div>
    </section>

    <section class="ui-panel">
        <h2 class="font-display text-lg font-bold">Declaration</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="declaration_accepted" value="1" @checked(old('declaration_accepted', data_get($form, 'declaration_accepted')))>
                <span>Parent/guardian has signed the declaration</span>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Date signed</span>
                <input type="date" name="signed_on" value="{{ old('signed_on', data_get($form, 'signed_on')) }}" class="ui-input">
            </label>
        </div>
    </section>

    <section class="ui-panel">
        <h2 class="font-display text-lg font-bold">Attachments</h2>
        <p class="mt-1 text-sm text-navy/60">Optional. Upload the signed PDFs, parent ID, and child birth certificate.</p>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <label class="flex flex-col gap-1 text-sm">
                <span>Signed application form (PDF)</span>
                <input type="file" name="application_form" accept="application/pdf" class="ui-input" data-max-kilobytes="10240" data-file-label="signed application form">
                @if ($isEditing && filled($application->application_form_path))
                    <a href="{{ route('admin.applications.documents.application-form', $application) }}" class="ui-link">Download current application form</a>
                @endif
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Signed finance agreement (PDF)</span>
                <input type="file" name="financial_agreement_document" accept="application/pdf" class="ui-input" data-max-kilobytes="10240" data-file-label="signed finance agreement">
                @if ($isEditing && filled($application->financial_agreement_path))
                    <a href="{{ route('admin.applications.documents.financial-agreement', $application) }}" class="ui-link">Download current finance agreement</a>
                @endif
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Parent ID</span>
                <input type="file" name="parent_id_document" accept="application/pdf,image/jpeg,image/png,image/webp" class="ui-input" data-max-kilobytes="10240" data-file-label="parent ID">
                @if ($isEditing && filled($application->parent_id_document_path))
                    <a href="{{ route('admin.applications.documents.parent-id', $application) }}" class="ui-link">Download current parent ID</a>
                @endif
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span>Child birth certificate</span>
                <input type="file" name="birth_certificate" accept="application/pdf,image/jpeg,image/png,image/webp" class="ui-input" data-max-kilobytes="10240" data-file-label="child birth certificate">
                @if ($isEditing && filled($application->birth_certificate_path))
                    <a href="{{ route('admin.applications.documents.birth-certificate', $application) }}" class="ui-link">Download current child birth certificate</a>
                @endif
            </label>
        </div>
    </section>
</div>
