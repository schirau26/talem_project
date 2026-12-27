import Chart from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', () => {
    const errorPopupDurationMs = 5000;

    const startErrorPopup = (popup) => {
        const bar = popup.querySelector('[data-error-popup-bar]');
        let closeTimer = null;

        const closePopup = () => {
            if (closeTimer) {
                window.clearTimeout(closeTimer);
            }

            popup.remove();
        };

        popup.querySelector('[data-error-popup-close]')?.addEventListener('click', closePopup);

        if (bar) {
            window.requestAnimationFrame(() => {
                bar.classList.add('is-running');
            });
        }

        closeTimer = window.setTimeout(closePopup, errorPopupDurationMs);
    };

    const showErrorPopup = (messages) => {
        const template = document.querySelector('[data-error-popup-template]');

        if (! template || messages.length === 0) {
            return;
        }

        document.querySelector('[data-error-popup]')?.remove();

        const popup = template.content.firstElementChild.cloneNode(true);
        const list = popup.querySelector('[data-error-popup-messages]');

        messages.forEach((message) => {
            const item = document.createElement('li');
            item.textContent = message;
            list?.appendChild(item);
        });

        document.body.appendChild(popup);
        startErrorPopup(popup);
    };

    document.querySelectorAll('[data-error-popup-open]').forEach((popup) => {
        startErrorPopup(popup);
    });

    const fieldLabel = (field) => {
        const labelledBy = field.getAttribute('aria-label');
        const wrappingLabel = field.closest('label')?.querySelector('span')?.textContent?.trim();
        const section = field.closest('section')?.querySelector('h2')?.textContent?.trim();
        const label = labelledBy || wrappingLabel || field.name || 'This field';

        return section ? `${section}: ${label}` : label;
    };

    const fieldErrorMessage = (field) => {
        const label = fieldLabel(field);

        if (field.validity.valueMissing) {
            return `${label} is required.`;
        }

        if (field.validity.typeMismatch && field.type === 'email') {
            return 'Enter a valid email address.';
        }

        if (field.validity.rangeOverflow || field.validity.rangeUnderflow) {
            return field.validationMessage || `${label} is outside the allowed range.`;
        }

        return field.validationMessage || `${label} is invalid.`;
    };

    const formErrorMessages = (form) => {
        const messages = [];

        form.querySelectorAll('input, select, textarea').forEach((field) => {
            if (field.disabled || field.type === 'hidden' || field.type === 'submit' || field.type === 'button') {
                return;
            }

            if (! field.checkValidity()) {
                messages.push(fieldErrorMessage(field));
            }
        });

        form.querySelectorAll('input[type="file"][data-max-kilobytes]').forEach((input) => {
            const maxKilobytes = Number(input.dataset.maxKilobytes);
            const selectedFile = input.files?.[0];

            if (! selectedFile || ! maxKilobytes) {
                return;
            }

            if (selectedFile.size > maxKilobytes * 1024) {
                const fileLabel = input.dataset.fileLabel || 'file';
                const maxMegabytes = maxKilobytes / 1024;

                messages.push(`The ${fileLabel} must be ${maxMegabytes} MB or smaller.`);
            }
        });

        return [...new Set(messages)];
    };

    let pendingConfirmForm = null;

    const closeConfirmPopup = () => {
        document.querySelector('[data-confirm-popup]')?.remove();
        pendingConfirmForm = null;
    };

    const showConfirmPopup = (form) => {
        const template = document.querySelector('[data-confirm-popup-template]');
        const message = form.dataset.confirm;

        if (! template || ! message) {
            return;
        }

        closeConfirmPopup();
        document.querySelector('[data-error-popup]')?.remove();

        const popup = template.content.firstElementChild.cloneNode(true);
        const messageElement = popup.querySelector('[data-confirm-popup-message]');

        if (messageElement) {
            messageElement.textContent = message;
        }

        pendingConfirmForm = form;
        document.body.appendChild(popup);

        popup.querySelectorAll('[data-confirm-popup-cancel]').forEach((button) => {
            button.addEventListener('click', closeConfirmPopup);
        });

        popup.querySelector('[data-confirm-popup-accept]')?.addEventListener('click', () => {
            const confirmedForm = pendingConfirmForm;

            closeConfirmPopup();

            if (! confirmedForm) {
                return;
            }

            confirmedForm.dataset.confirmed = 'true';
            confirmedForm.requestSubmit();
        });

        popup.querySelector('[data-confirm-popup-accept]')?.focus();
    };

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && document.querySelector('[data-confirm-popup]')) {
            closeConfirmPopup();
        }
    });

    document.querySelectorAll('form').forEach((form) => {
        form.noValidate = true;

        form.addEventListener('submit', (event) => {
            if (form.dataset.confirm && form.dataset.confirmed !== 'true') {
                if (document.querySelector('[data-confirm-popup-template]')) {
                    event.preventDefault();
                    showConfirmPopup(form);

                    return;
                }
            }

            delete form.dataset.confirmed;

            const messages = formErrorMessages(form);

            if (messages.length > 0) {
                event.preventDefault();
                showErrorPopup(messages);
            }
        });
    });

    const paymentMethod = document.querySelector('[data-payment-method]');
    const paymentAmount = document.querySelector('[data-payment-amount]');

    const scheduledAmount = () => {
        if (! paymentMethod) {
            return null;
        }

        const selectedOption = paymentMethod.options[paymentMethod.selectedIndex];

        return selectedOption?.dataset.amount || null;
    };

    const fillScheduledAmount = () => {
        const defaultAmount = scheduledAmount();

        if (paymentAmount && defaultAmount) {
            paymentAmount.value = defaultAmount;
        }
    };

    if (paymentMethod && paymentAmount) {
        paymentMethod.addEventListener('change', fillScheduledAmount);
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

    document.querySelectorAll('[data-row-href]').forEach((row) => {
        const openRow = () => {
            const href = row.dataset.rowHref;

            if (href) {
                window.location.href = href;
            }
        };

        row.addEventListener('click', (event) => {
            if (event.target.closest('a, button, input, select, textarea, label, form')) {
                return;
            }

            openRow();
        });

        row.addEventListener('keydown', (event) => {
            if (event.target.closest('a, button, input, select, textarea, label, form')) {
                return;
            }

            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openRow();
            }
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

    const overviewCharts = window.schoolOverviewCharts;

    if (! overviewCharts) {
        return;
    }

    const navy = '#0b1f3a';
    const brandRed = '#c8102e';
    const navySoft = '#16345c';
    const line = '#d7e0ec';

    const moneyChart = (canvasId, type, labels, datasets, extraOptions = {}) => {
        const canvas = document.getElementById(canvasId);

        if (! canvas) {
            return;
        }

        new Chart(canvas, {
            type,
            data: { labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                },
                ...extraOptions,
            },
        });
    };

    moneyChart(
        'chart-billed-collected',
        'bar',
        overviewCharts.billed_vs_collected?.labels ?? [],
        [
            {
                label: 'Billed',
                data: overviewCharts.billed_vs_collected?.billed ?? [],
                backgroundColor: navy,
            },
            {
                label: 'Collected',
                data: overviewCharts.billed_vs_collected?.collected ?? [],
                backgroundColor: brandRed,
            },
        ],
        { scales: { y: { beginAtZero: true, grid: { color: line } } } },
    );

    moneyChart(
        'chart-collection-rate',
        'line',
        overviewCharts.collection_rate?.labels ?? [],
        [
            {
                label: 'Collection rate %',
                data: overviewCharts.collection_rate?.rates ?? [],
                borderColor: brandRed,
                backgroundColor: brandRed,
                tension: 0.25,
            },
        ],
        { scales: { y: { beginAtZero: true, max: 100, grid: { color: line } } } },
    );

    moneyChart(
        'chart-outstanding-class',
        'bar',
        overviewCharts.outstanding_by_class?.labels ?? [],
        [
            {
                label: 'Outstanding',
                data: overviewCharts.outstanding_by_class?.amounts ?? [],
                backgroundColor: navySoft,
            },
        ],
        { scales: { y: { beginAtZero: true, grid: { color: line } } } },
    );

    moneyChart(
        'chart-payment-methods',
        'doughnut',
        overviewCharts.payment_methods?.labels ?? [],
        [
            {
                label: 'Amount',
                data: overviewCharts.payment_methods?.amounts ?? [],
                backgroundColor: [navy, brandRed, navySoft],
            },
        ],
    );

    moneyChart(
        'chart-arrears-ageing',
        'bar',
        overviewCharts.arrears_ageing?.labels ?? [],
        [
            {
                label: 'Overdue',
                data: overviewCharts.arrears_ageing?.amounts ?? [],
                backgroundColor: brandRed,
            },
        ],
        { scales: { y: { beginAtZero: true, grid: { color: line } } } },
    );

    moneyChart(
        'chart-invoice-status',
        'doughnut',
        overviewCharts.invoice_status?.labels ?? [],
        [
            {
                label: 'Invoices',
                data: overviewCharts.invoice_status?.counts ?? [],
                backgroundColor: [brandRed, navySoft, navy],
            },
        ],
    );
});
