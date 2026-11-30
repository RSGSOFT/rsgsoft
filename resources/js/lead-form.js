// Lead form progressive enhancement. The form is a normal POST; without JS the server enforces everything.
const root = document.querySelector('[data-lead-root]');
const form = root?.querySelector('[data-lead-form]');

if (root && !form) {
    // Success state: bring the confirmation into view for keyboard and screen reader users.
    root.querySelector('[data-lead-success]')?.focus({ preventScroll: false });
}

if (form) {
    const consent = form.querySelector('[data-lead-consent]');
    const submit = form.querySelector('[data-lead-submit]');
    const hint = form.querySelector('[data-lead-hint]');
    const label = form.querySelector('[data-lead-label]');
    const spinner = form.querySelector('[data-lead-spinner]');
    const idleText = label ? label.textContent : '';
    const lockable = form.querySelectorAll('input:not([type="hidden"]):not([type="checkbox"]), textarea');
    const nameField = form.querySelector('#lead-name');
    const phoneField = form.querySelector('#lead-phone');
    const emailField = form.querySelector('#lead-email');
    const errorText = form.dataset;
    let sending = false;

    const digitsOf = (value) => value.replace(/\D/g, '');

    // Uzbek numbers get the +998 90 123 45 67 shape. Foreign ones (+ with another code) and anything longer stay as typed.
    const maskPhone = (value) => {
        const digits = digitsOf(value);
        const hasPlus = value.trimStart().startsWith('+');

        if (hasPlus && digits.length < 3) {
            return value;
        }
        if (hasPlus && !digits.startsWith('998')) {
            return value;
        }

        const local = digits.startsWith('998') && (hasPlus || digits.length > 9) ? digits.slice(3) : digits;

        if (local.length > 9) {
            return value;
        }

        return ['+998', local.slice(0, 2), local.slice(2, 5), local.slice(5, 7), local.slice(7, 9)].filter(Boolean).join(' ');
    };

    const showError = (field, message) => {
        const id = `${field.id}-error`;
        let error = document.getElementById(id);

        if (!error) {
            error = document.createElement('p');
            error.id = id;
            error.className = 'text-[0.88rem] text-red-text';
            field.after(error);
        }

        error.textContent = message;
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', id);
        field.classList.replace('border-line', 'border-red');
    };

    const clearError = (field) => {
        document.getElementById(`${field.id}-error`)?.remove();
        field.removeAttribute('aria-invalid');
        field.removeAttribute('aria-describedby');
        field.classList.replace('border-red', 'border-line');
    };

    // Mirrors StoreLeadRequest for instant feedback. The server stays the authority.
    const problemWith = (field) => {
        const value = field.value.trim();

        if (field === nameField) {
            if (value === '') {
                return errorText.errorNameRequired;
            }
            return [...value].length < 2 ? errorText.errorNameMin : null;
        }
        if (field === phoneField) {
            if (digitsOf(value) === '') {
                return errorText.errorPhoneRequired;
            }
            const count = digitsOf(value).length;
            return count < 9 || count > 15 ? errorText.errorPhoneDigits : null;
        }
        return value !== '' && !/^[^\s@]+@[^\s@]+$/.test(value) ? errorText.errorEmail : null;
    };

    const validate = (field) => {
        const problem = problemWith(field);

        if (problem) {
            showError(field, problem);
        } else {
            clearError(field);
        }

        return !problem;
    };

    const fields = [nameField, phoneField, emailField].filter(Boolean);

    fields.forEach((field) => {
        field.addEventListener('blur', () => {
            // Tabbing through an empty field is not a mistake yet; the submit check covers it.
            if (field.value.trim() !== '' || field.getAttribute('aria-invalid') === 'true') {
                validate(field);
            }
        });
        field.addEventListener('input', () => {
            if (field.getAttribute('aria-invalid') === 'true') {
                validate(field);
            }
        });
    });

    if (phoneField) {
        phoneField.addEventListener('focus', () => {
            if (phoneField.value === '') {
                phoneField.value = '+998 ';
            }
        });
        phoneField.addEventListener('input', (event) => {
            const atEnd = phoneField.selectionStart === phoneField.value.length;

            // Deleting and editing mid-number must not fight the caret.
            if (atEnd && !event.inputType?.startsWith('delete')) {
                phoneField.value = maskPhone(phoneField.value);
            }
        });
        // An untouched +998 prefix counts as empty. This runs after the blur check above, so it also drops that check's error.
        phoneField.addEventListener('blur', () => {
            if (digitsOf(phoneField.value) === '998' || digitsOf(phoneField.value) === '') {
                phoneField.value = '';
                clearError(phoneField);
            }
        });
    }

    const syncConsent = () => {
        const blocked = !consent.checked;
        submit.setAttribute('aria-disabled', String(blocked));
        submit.classList.toggle('opacity-60', blocked);
        if (hint) {
            hint.hidden = !blocked;
        }
    };

    const setSending = (on) => {
        sending = on;
        submit.setAttribute('aria-busy', String(on));
        if (spinner) {
            spinner.hidden = !on;
        }
        if (label) {
            label.textContent = on ? submit.dataset.sendingLabel : idleText;
        }
        lockable.forEach((el) => {
            el.readOnly = on;
        });
        form.classList.toggle('pointer-events-none', on);
        if (!on) {
            syncConsent();
        }
    };

    if (consent && submit) {
        syncConsent();
        consent.addEventListener('change', syncConsent);

        form.addEventListener('submit', (event) => {
            if (sending) {
                event.preventDefault();
                return;
            }
            if (!consent.checked) {
                event.preventDefault();
                consent.focus();
                return;
            }

            // Every field is checked, so all problems show at once; only the first one takes focus.
            const invalid = fields.filter((field) => !validate(field));

            if (invalid.length > 0) {
                event.preventDefault();
                invalid.forEach((field) => field.closest('details')?.setAttribute('open', ''));
                invalid[0].focus();
                return;
            }

            // Defer so the browser still serialises the fields before they turn read-only.
            setTimeout(() => setSending(true), 0);
        });

        submit.addEventListener('click', (event) => {
            if (sending || !consent.checked) {
                event.preventDefault();
                if (!sending) {
                    consent.focus();
                }
            }
        });

        // Back/forward cache restores the page with the sending state still on.
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                setSending(false);
            }
        });
    }

    // Focus the first invalid field after a failed submit.
    form.querySelector('[aria-invalid="true"]')?.focus();
}
