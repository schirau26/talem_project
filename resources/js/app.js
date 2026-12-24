document.addEventListener('DOMContentLoaded', () => {
    const paymentMethod = document.querySelector('[data-payment-method]');
    const paymentAmount = document.querySelector('[data-payment-amount]');
    const academicYear = document.querySelector('[data-academic-year]');
    const schoolClass = document.querySelector('[data-school-class]');

    const scheduledAmount = () => {
        if (! paymentMethod) {
            return null;
        }

        const amounts = JSON.parse(paymentMethod.dataset.feeAmounts || '{}');
        const yearId = academicYear?.value ?? '';
        const classId = schoolClass?.value ?? '';
        const method = paymentMethod.value;
        const selectedOption = paymentMethod.options[paymentMethod.selectedIndex];

        return amounts[`${yearId}:${classId}:${method}`]
            || amounts[`${yearId}::${method}`]
            || selectedOption?.dataset.amount
            || null;
    };

    const fillScheduledAmount = () => {
        const defaultAmount = scheduledAmount();

        if (paymentAmount && defaultAmount) {
            paymentAmount.value = defaultAmount;
        }
    };

    if (paymentMethod && paymentAmount) {
        paymentMethod.addEventListener('change', fillScheduledAmount);
        academicYear?.addEventListener('change', fillScheduledAmount);
        schoolClass?.addEventListener('change', fillScheduledAmount);
    }

    const setFieldValue = (name, value) => {
        const field = document.querySelector(`[name="${name}"]`);

        if (field) {
            field.value = value ?? '';
        }
    };

    const fillGuardianFields = (prefix, option) => {
        setFieldValue(`${prefix}[first_names]`, option?.dataset.firstNames);
        setFieldValue(`${prefix}[surname]`, option?.dataset.surname);
        setFieldValue(`${prefix}[id_number]`, option?.dataset.idNumber);
        setFieldValue(`${prefix}[cell_number]`, option?.dataset.cellNumber);
    };

    const selectGuardian = (prefix, guardianId, relationship) => {
        const select = document.querySelector(`[name="${prefix}[id]"]`);

        if (! select) {
            return;
        }

        select.value = guardianId ?? '';
        const option = select.options[select.selectedIndex];

        if (select.value) {
            fillGuardianFields(prefix, option);
        }

        if (relationship) {
            setFieldValue(`${prefix}[relationship]`, relationship);
        }
    };

    document.querySelectorAll('[data-existing-guardian]').forEach((select) => {
        select.addEventListener('change', () => {
            const prefix = select.name.replace('[id]', '');
            const option = select.options[select.selectedIndex];

            if (! select.value) {
                fillGuardianFields(prefix, null);
                setFieldValue(`${prefix}[relationship]`, '');
                return;
            }

            fillGuardianFields(prefix, option);
        });
    });

    const reregistrationToggle = document.querySelector('[data-reregistration-toggle]');
    const existingLearnerPicker = document.querySelector('[data-existing-learner-picker]');
    const existingLearnerSelect = document.querySelector('[data-existing-learner]');

    const fillLearnerFields = (option) => {
        setFieldValue('learner[first_names]', option?.dataset.firstNames);
        setFieldValue('learner[surname]', option?.dataset.surname);
        setFieldValue('learner[date_of_birth]', option?.dataset.dateOfBirth);
        setFieldValue('learner[gender]', option?.dataset.gender);
        setFieldValue('learner[nationality]', option?.dataset.nationality);
        setFieldValue('learner[home_language]', option?.dataset.homeLanguage);
    };

    if (reregistrationToggle && existingLearnerPicker && existingLearnerSelect) {
        const syncLearnerPicker = () => {
            existingLearnerPicker.classList.toggle('hidden', ! reregistrationToggle.checked);
            existingLearnerSelect.disabled = ! reregistrationToggle.checked;

            if (! reregistrationToggle.checked) {
                existingLearnerSelect.value = '';
            }
        };

        reregistrationToggle.addEventListener('change', syncLearnerPicker);
        existingLearnerSelect.addEventListener('change', () => {
            const option = existingLearnerSelect.options[existingLearnerSelect.selectedIndex];

            if (! existingLearnerSelect.value) {
                fillLearnerFields(null);
                return;
            }

            fillLearnerFields(option);
            selectGuardian('primary_guardian', option.dataset.primaryGuardianId, option.dataset.primaryRelationship);
            selectGuardian('secondary_guardian', option.dataset.secondaryGuardianId, option.dataset.secondaryRelationship);
        });

        syncLearnerPicker();
    }

    const sidebar = document.querySelector('[data-sidebar]');
    const sidebarBackdrop = document.querySelector('[data-sidebar-backdrop]');
    const openSidebar = () => {
        sidebar?.classList.remove('-translate-x-full');
        sidebarBackdrop?.classList.remove('hidden');
    };
    const closeSidebar = () => {
        sidebar?.classList.add('-translate-x-full');
        sidebarBackdrop?.classList.add('hidden');
    };

    document.querySelector('[data-sidebar-open]')?.addEventListener('click', openSidebar);
    sidebarBackdrop?.addEventListener('click', closeSidebar);

    document.querySelectorAll('[data-nav-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const group = button.closest('[data-nav-group]');
            const panel = group?.querySelector('[data-nav-panel]');
            const chevron = button.querySelector('[data-nav-chevron]');
            const expanded = button.getAttribute('aria-expanded') === 'true';

            button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            panel?.classList.toggle('hidden', expanded);
            chevron?.classList.toggle('rotate-180', ! expanded);
        });
    });

    document.querySelectorAll('[data-slider]').forEach((slider) => {
        const track = slider.querySelector('[data-slider-track]');
        const slides = track ? Array.from(track.children) : [];

        if (! track || slides.length < 2) {
            return;
        }

        let index = 0;
        const goTo = (nextIndex) => {
            index = (nextIndex + slides.length) % slides.length;
            track.style.transform = `translateX(-${index * 100}%)`;
        };

        slider.querySelector('[data-slider-prev]')?.addEventListener('click', () => goTo(index - 1));
        slider.querySelector('[data-slider-next]')?.addEventListener('click', () => goTo(index + 1));

        window.setInterval(() => goTo(index + 1), 6000);
    });
});
