/**
 * @file Client-side form validation for the registration and login forms.
 *
 * Why validate in the browser at all if PHP checks everything again?
 * For the USER: mistakes are shown instantly, next to the field, without
 * a round trip to the server. It is NOT security: anyone can switch
 * JavaScript off or send a request directly, so register.php and
 * login.php repeat every rule with the Validator class.
 *
 * The rules below mirror the PHP rules exactly. The registration code is
 * only checked for format here: the real codes must never be sent to the
 * browser, because anyone can read JavaScript files.
 */

'use strict';

/**
 * A rule receives the field's value and the whole form, and returns an
 * error message, or '' if the value is fine.
 *
 * @callback Rule
 * @param {string} value Current value of the field.
 * @param {HTMLFormElement} form The form (for rules comparing two fields).
 * @returns {string} Error message, or '' when valid.
 */

/** Simple email check (the server uses PHP's stricter FILTER_VALIDATE_EMAIL). */
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/**
 * Small factories that build reusable rules.
 * e.g. required('Email') returns a function that checks the value is not empty.
 */
const rule = {
    /**
     * @param {string} label Field name used in the message.
     * @returns {Rule}
     */
    required: (label) => (value) => (value.trim() === '' ? `${label} is required.` : ''),

    /**
     * @param {number} min Minimum length.
     * @param {number} max Maximum length.
     * @param {string} label Field name used in the message.
     * @returns {Rule}
     */
    length: (min, max, label) => (value) => {
        const length = [...value].length; // counts characters correctly, even emoji
        return length < min || length > max ? `${label} must be between ${min} and ${max} characters.` : '';
    },

    /**
     * @param {RegExp} pattern Pattern the value must match.
     * @param {string} message Message if it does not.
     * @returns {Rule}
     */
    pattern: (pattern, message) => (value) => (pattern.test(value) ? '' : message),

    /** @type {Rule} */
    email: (value) => (EMAIL_PATTERN.test(value.trim()) ? '' : 'Enter a valid email address, e.g. name@example.com.'),

    /**
     * @param {string} otherField Name of the field this one must equal.
     * @param {string} message Message if they differ.
     * @returns {Rule}
     */
    matches: (otherField, message) => (value, form) => (value === form.elements[otherField].value ? '' : message),
};

/**
 * Rules for each form, keyed by the form's data-validate attribute and then
 * by field name. Rules run in order and the first failure is shown.
 *
 * @type {Object<string, Object<string, Rule[]>>}
 */
const FORM_RULES = {
    register: {
        username: [
            rule.required('Username'),
            rule.length(3, 50, 'Username'),
            rule.pattern(/^[A-Za-z0-9_]+$/, 'Username may only contain letters, numbers and underscores.'),
        ],
        email: [rule.required('Email'), rule.length(3, 255, 'Email'), rule.email],
        password: [
            rule.required('Password'),
            rule.length(8, 72, 'Password'),
            rule.pattern(/^(?=.*[A-Za-z])(?=.*\d).+$/, 'Password must contain at least one letter and one number.'),
        ],
        confirm_password: [
            rule.required('Password confirmation'),
            rule.matches('password', 'The two passwords do not match.'),
        ],
        role_id: [
            rule.required('Role'),
            rule.pattern(/^[12]$/, 'Choose Member or Librarian.'),
        ],
        registration_code: [
            rule.required('Registration code'),
            rule.pattern(/^\s*[A-Za-z]{4}\d{4}\s*$/, 'Registration codes have 4 letters followed by 4 numbers.'),
        ],
    },
    login: {
        email: [rule.required('Email'), rule.email],
        password: [rule.required('Password')],
    },
};

/**
 * Show an error under a field and mark it red (Bulma's is-danger class).
 * Select boxes keep the red style on their wrapping <div class="select">.
 *
 * @param {HTMLInputElement|HTMLSelectElement} field The form control.
 * @param {string} message Error text ('' clears the error).
 * @returns {void}
 */
function setFieldError(field, message) {
    const errorElement = document.getElementById(`${field.id}-error`);
    const styledElement = field.tagName === 'SELECT' ? field.parentElement : field;
    const hasError = message !== '';

    styledElement.classList.toggle('is-danger', hasError);
    field.setAttribute('aria-invalid', String(hasError));

    if (errorElement) {
        errorElement.textContent = message;
    }
}

/**
 * Run all rules for one field and display the result.
 *
 * @param {HTMLFormElement} form The form.
 * @param {string} name Field name.
 * @param {Rule[]} rules Rules for that field.
 * @returns {boolean} True if the field is valid.
 */
function validateField(form, name, rules) {
    const field = form.elements[name];

    if (!field) {
        return true;
    }

    let message = '';

    for (const check of rules) {
        message = check(field.value, form);
        if (message !== '') {
            break;
        }
    }

    setFieldError(field, message);

    return message === '';
}

/**
 * Validate every field of a form.
 *
 * @param {HTMLFormElement} form The form.
 * @param {Object<string, Rule[]>} rules Rules for this form.
 * @returns {boolean} True if every field is valid.
 */
function validateForm(form, rules) {
    let allValid = true;

    Object.entries(rules).forEach(([name, fieldRules]) => {
        // Run EVERY field (no early exit) so all errors appear at once.
        if (!validateField(form, name, fieldRules)) {
            allValid = false;
        }
    });

    return allValid;
}

/**
 * Attach validation to a form:
 * - on submit: check everything, block sending if anything is wrong;
 * - when leaving a field (blur): check that field;
 * - while typing in a field that already shows an error: re-check live,
 *   so the message disappears as soon as it is fixed.
 *
 * @param {HTMLFormElement} form A form with a data-validate attribute.
 * @returns {void}
 */
function initFormValidation(form) {
    const rules = FORM_RULES[form.dataset.validate];

    if (!rules) {
        return;
    }

    form.addEventListener('submit', (event) => {
        if (!validateForm(form, rules)) {
            event.preventDefault(); // stop the form from being sent
            const firstInvalid = form.querySelector('[aria-invalid="true"]');
            if (firstInvalid) {
                firstInvalid.focus();
            }
        }
    });

    Object.entries(rules).forEach(([name, fieldRules]) => {
        const field = form.elements[name];

        if (!field) {
            return;
        }

        field.addEventListener('blur', () => {
            if (field.value !== '') {
                validateField(form, name, fieldRules);
            }
        });

        field.addEventListener(field.tagName === 'SELECT' ? 'change' : 'input', () => {
            if (field.getAttribute('aria-invalid') === 'true') {
                validateField(form, name, fieldRules);
            }
        });
    });

    // Changing the password must re-check "confirm password" if it was already typed.
    const password = form.elements.password;
    const confirm = form.elements.confirm_password;

    if (password && confirm && rules.confirm_password) {
        password.addEventListener('input', () => {
            if (confirm.value !== '') {
                validateField(form, 'confirm_password', rules.confirm_password);
            }
        });
    }
}

/**
 * Live password checklist (ticks each requirement as it is met).
 *
 * @param {HTMLElement} list <ul data-password-checklist="fieldName"> element.
 * @returns {void}
 */
function initPasswordChecklist(list) {
    const input = document.getElementById(list.dataset.passwordChecklist);

    if (!input) {
        return;
    }

    const checks = {
        length: (value) => [...value].length >= 8,
        letter: (value) => /[A-Za-z]/.test(value),
        number: (value) => /\d/.test(value),
    };

    // The checklist replaces the static hint text (which stays for users without JavaScript).
    const staticHint = document.getElementById(`${input.id}-help`);
    if (staticHint) {
        staticHint.hidden = true;
    }
    list.hidden = false;

    const update = () => {
        Object.entries(checks).forEach(([name, test]) => {
            list.querySelector(`[data-check="${name}"]`).classList.toggle('is-met', test(input.value));
        });
    };

    input.addEventListener('input', update);
    update();
}

/**
 * "Show / Hide" button next to a password input.
 *
 * @param {HTMLButtonElement} button Button with data-toggle-password="fieldId".
 * @returns {void}
 */
function initPasswordToggle(button) {
    const input = document.getElementById(button.dataset.togglePassword);

    if (!input) {
        return;
    }

    button.addEventListener('click', () => {
        const isHidden = input.type === 'password';

        input.type = isHidden ? 'text' : 'password';
        button.textContent = isHidden ? 'Hide' : 'Show';
        button.setAttribute('aria-pressed', String(isHidden));
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-validate]').forEach(initFormValidation);
    document.querySelectorAll('[data-password-checklist]').forEach(initPasswordChecklist);
    document.querySelectorAll('[data-toggle-password]').forEach(initPasswordToggle);
});
