// Interaksi bersama: pesan, validasi inline, dan pencegah submit ganda.
(() => {
    const formControls = 'input:not([type="hidden"]), select, textarea';

    function ensureFieldId(field) {
        if (!field.id || document.getElementById(field.id) !== field) {
            const name = field.name.replace(/[^\w-]+/g, '-').replace(/^-|-$/g, '') || 'field';
            const baseId = `field-${name}`;
            let id = baseId;
            let suffix = 2;
            while (document.getElementById(id)) id = `${baseId}-${suffix++}`;
            field.id = id;
        }

        return field.id;
    }

    function addDescription(field, descriptionId) {
        const descriptions = new Set((field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
        descriptions.add(descriptionId);
        field.setAttribute('aria-describedby', [...descriptions].join(' '));
        field.setAttribute('aria-invalid', 'true');
    }

    function findFormField(name) {
        for (const form of document.forms) {
            const field = form.elements.namedItem(name);
            if (field) return field;
        }

        return null;
    }

    function relatedFields(field) {
        const group = field.form?.elements.namedItem(field.name);
        return group instanceof RadioNodeList ? [...group] : [field];
    }

    document.querySelectorAll('label:not([for])').forEach((label) => {
        const field = label.nextElementSibling;
        if (!(field instanceof HTMLElement) || !field.matches(formControls)) return;
        label.htmlFor = ensureFieldId(field);
    });

    let serverErrorIndex = 0;
    document.querySelectorAll('[data-field-error]').forEach((error) => {
        const fieldGroup = findFormField(error.dataset.fieldError);
        const field = fieldGroup instanceof RadioNodeList ? fieldGroup[0] : fieldGroup;
        if (!(field instanceof HTMLElement)) return;

        error.classList.add('bs-field-error');
        error.id = `${ensureFieldId(field)}-error-${serverErrorIndex++}`;
        error.dataset.errorFor = field.id;
        addDescription(field, error.id);

        const fieldset = field.closest('fieldset');
        (fieldset || field).insertAdjacentElement('afterend', error);
    });

    document.querySelectorAll('.bs-validation-summary').forEach((summary) => {
        if (!summary.querySelector('[data-field-error]')) summary.remove();
    });

    document.addEventListener('invalid', (event) => {
        const field = event.target;
        if (!(field instanceof HTMLElement) || !field.matches(formControls)) return;

        const id = ensureFieldId(relatedFields(field)[0]);
        const errorId = `${id}-client-error`;
        let error = document.getElementById(errorId);
        if (!error) {
            error = document.createElement('span');
            error.id = errorId;
            error.className = 'bs-field-error';
            error.dataset.clientError = 'true';
            (field.closest('fieldset') || field).insertAdjacentElement('afterend', error);
        }
        error.textContent = field.validationMessage;
        relatedFields(field).forEach((relatedField) => addDescription(relatedField, errorId));
    }, true);

    function clearFieldError(event) {
        const field = event.target;
        if (!(field instanceof HTMLElement) || !field.matches(formControls) || !field.validity.valid) return;

        const fields = relatedFields(field);
        const id = ensureFieldId(fields[0]);
        const errors = [...document.querySelectorAll('.bs-field-error')].filter((error) =>
            error.dataset.errorFor === id || error.id === `${id}-client-error`,
        );
        const errorIds = new Set(errors.map((error) => error.id));
        fields.forEach((relatedField) => {
            relatedField.removeAttribute('aria-invalid');
            const descriptions = (relatedField.getAttribute('aria-describedby') || '')
                .split(/\s+/)
                .filter((value) => !errorIds.has(value));
            if (descriptions.length) relatedField.setAttribute('aria-describedby', descriptions.join(' '));
            else relatedField.removeAttribute('aria-describedby');
        });
        errors.forEach((error) => error.remove());
    }

    document.addEventListener('input', clearFieldError, true);
    document.addEventListener('change', clearFieldError, true);

    const pickupCountdowns = [...document.querySelectorAll('[data-pickup-countdown]')];
    if (pickupCountdowns.length) {
        const updatePickupCountdowns = () => pickupCountdowns.forEach((element) => {
            const seconds = Number(element.dataset.pickupCountdown) - Math.floor(Date.now() / 1000);
            if (seconds <= 0) {
                element.dataset.expired = 'true';
                element.textContent = 'Batas pengambilan terlewati; status hangus diproses otomatis.';
                return;
            }

            const hours = String(Math.floor(seconds / 3600)).padStart(2, '0');
            const minutes = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
            const remainingSeconds = String(seconds % 60).padStart(2, '0');
            element.textContent = `Waktu pengambilan tersisa ${hours}:${minutes}:${remainingSeconds}`;
        });

        updatePickupCountdowns();
        window.setInterval(updatePickupCountdowns, 1000);
    }

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const submitter = event.submitter instanceof HTMLButtonElement
            ? event.submitter
            : form.querySelector('button[type="submit"]');
        if (form.dataset.submitting === 'true' || submitter?.disabled) {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';
        const text = submitter?.dataset.loadingText || (form.method === 'get' ? 'Memuat…' : 'Memproses…');
        form.setAttribute('aria-busy', 'true');
        if (!(submitter instanceof HTMLButtonElement)) {
            let status = form.querySelector('[data-submit-status]');
            if (!status) {
                status = document.createElement('span');
                status.className = 'bs-sr-only';
                status.dataset.submitStatus = 'true';
                status.setAttribute('role', 'status');
                form.append(status);
            }
            status.textContent = text;
            return;
        }

        submitter.disabled = true;
        submitter.setAttribute('aria-busy', 'true');
        submitter.setAttribute('aria-label', text);
        submitter.replaceChildren();

        const spinner = document.createElement('span');
        spinner.className = 'bs-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        submitter.append(spinner, document.createTextNode(text));
    });

    document.addEventListener('click', (event) => {
        const dismissButton = event.target.closest('[data-dismiss-alert]');
        if (dismissButton) {
            dismissButton.closest('[data-dismissible-alert]')?.remove();
            return;
        }

        if (event.target.closest('[data-print]')) window.print();
    });
})();
