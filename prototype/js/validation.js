/**
 * @file Form validation for the register and login forms.
 * PHP checks everything again on the server. The real registration
 * codes are not in this file, only their format.
 */

'use strict';

/**
 * A rule returns an error message, or '' if the value is fine.
 *
 * @callback Rule
 * @param {string} value Field value.
 * @param {HTMLFormElement} form The form.
 * @returns {string}
 */

/** Simple email pattern. */
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/** Functions that make validation rules. */
const rule = {
    /**
     * @param {string} label Field name.
     * @returns {Rule}
     */
    required: (label) => (value) => (value.trim() === '' ? `${label} is required.` : ''),

    /**
     * @param {number} min Min length.
     * @param {number} max Max length.
     * @param {string} label Field name.
     * @returns {Rule}
     */
    length: (min, max, label) => (value) => {
        const length = [...value].length; // count characters
        return length < min || length > max ? `${label} must be between ${min} and ${max} characters.` : '';
    },

    /**
     * @param {RegExp} pattern Pattern.
     * @param {string} message Error message.
     * @returns {Rule}
     */
    pattern: (pattern, message) => (value) => (pattern.test(value) ? '' : message),

    /** @type {Rule} */
    email: (value) => (EMAIL_PATTERN.test(value.trim()) ? '' : 'Enter a valid email address, e.g. name@example.com.'),

    /**
     * @param {string} otherField Field it must equal.
     * @param {string} message Error message.
     * @returns {Rule}
     */
    matches: (otherField, message) => (value, form) => (value === form.elements[otherField].value ? '' : message),
};

/**
 * Rules for each form and field.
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
 * Shows or clears a field's error.
 *
 * @param {HTMLInputElement|HTMLSelectElement} field Field.
 * @param {string} message Error ('' to clear).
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
 * Checks one field.
 *
 * @param {HTMLFormElement} form The form.
 * @param {string} name Field name.
 * @param {Rule[]} rules Rules.
 * @returns {boolean} True if valid.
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
 * Checks every field of a form.
 *
 * @param {HTMLFormElement} form The form.
 * @param {Object<string, Rule[]>} rules Rules.
 * @returns {boolean} True if all valid.
 */
function validateForm(form, rules) {
    let allValid = true;

    Object.entries(rules).forEach(([name, fieldRules]) => {
        // Check all fields so every error shows.
        if (!validateField(form, name, fieldRules)) {
            allValid = false;
        }
    });

    return allValid;
}

/**
 * Sets up validation on submit, blur and typing.
 *
 * @param {HTMLFormElement} form The form.
 * @returns {void}
 */
function initFormValidation(form) {
    const rules = FORM_RULES[form.dataset.validate];

    if (!rules) {
        return;
    }

    form.addEventListener('submit', (event) => {
        if (!validateForm(form, rules)) {
            event.preventDefault(); // stop sending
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

    // Re-check "confirm password" when the password changes.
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
 * Updates the password checklist while typing.
 *
 * @param {HTMLElement} list Checklist element.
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

    // Hide the plain hint when the checklist is shown.
    const staticHint = document.getElementById(`${input.id}-help`);
    if (staticHint) {
        staticHint.classList.add('is-hidden');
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
 * Show/Hide button for a password field.
 *
 * @param {HTMLButtonElement} button The button.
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
