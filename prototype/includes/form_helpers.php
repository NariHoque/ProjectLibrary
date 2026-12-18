<?php
/**
 * Helper functions for forms.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Gets a POST value as a string ('' if missing or not a string).
 *
 * @param string $key Field name.
 * @return string
 */
function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? $value : '';
}

/**
 * Turns an array into HTML attributes.
 *
 * @param array<string, string|int|bool|null> $attributes Attributes.
 * @return string
 */
function html_attributes(array $attributes): string
{
    $html = '';

    foreach ($attributes as $name => $value) {
        if ($value === true) {
            $html .= ' ' . e($name);
        } elseif ($value !== false && $value !== null) {
            $html .= ' ' . e($name) . '="' . e($value) . '"';
        }
    }

    return $html;
}

/**
 * Error message under a field.
 *
 * @param string                $field  Field name.
 * @param array<string, string> $errors Errors.
 * @return string
 */
function field_error(string $field, array $errors): string
{
    return '<p class="help is-danger" id="' . e($field) . '-error" aria-live="polite">'
        . e($errors[$field] ?? '')
        . '</p>';
}

/**
 * Basic attributes for an input.
 *
 * @param string                $name    Field name.
 * @param array<string, string> $errors  Errors.
 * @param bool                  $hasHelp Has a hint text?
 * @return array<string, string|bool>
 */
function base_input_attributes(string $name, array $errors, bool $hasHelp): array
{
    $hasError = isset($errors[$name]);

    return [
        'id'               => $name,
        'name'             => $name,
        'class'            => 'input' . ($hasError ? ' is-danger' : ''),
        'aria-invalid'     => $hasError ? 'true' : 'false',
        'aria-describedby' => trim($name . '-error' . ($hasHelp ? ' ' . $name . '-help' : '')),
    ];
}

/**
 * A text or email field with label, hint and error.
 *
 * @param string                              $name       Field name.
 * @param string                              $label      Label.
 * @param string                              $type       Input type.
 * @param string                              $value      Value.
 * @param array<string, string>               $errors     Errors.
 * @param array<string, string|int|bool|null> $attributes Extra attributes.
 * @param string                              $help       Hint text.
 * @return string
 */
function input_field(
    string $name,
    string $label,
    string $type,
    string $value,
    array $errors,
    array $attributes = [],
    string $help = ''
): string {
    $attrs = base_input_attributes($name, $errors, $help !== '')
        + ['type' => $type, 'value' => $value]
        + $attributes;

    $helpHtml = $help !== '' ? '<p class="help" id="' . e($name) . '-help">' . e($help) . '</p>' : '';

    return '<div class="field">'
        . '<label class="label" for="' . e($name) . '">' . e($label) . '</label>'
        . '<div class="control"><input' . html_attributes($attrs) . '></div>'
        . $helpHtml
        . field_error($name, $errors)
        . '</div>';
}

/**
 * A password field with a Show button. The old value is never printed.
 *
 * @param string                              $name       Field name.
 * @param string                              $label      Label.
 * @param array<string, string>               $errors     Errors.
 * @param array<string, string|int|bool|null> $attributes Extra attributes.
 * @param string                              $help       Hint text.
 * @return string
 */
function password_field(
    string $name,
    string $label,
    array $errors,
    array $attributes = [],
    string $help = ''
): string {
    $attrs = base_input_attributes($name, $errors, $help !== '')
        + ['type' => 'password']
        + $attributes;

    $helpHtml = $help !== '' ? '<p class="help" id="' . e($name) . '-help">' . e($help) . '</p>' : '';

    return '<div class="field">'
        . '<label class="label" for="' . e($name) . '">' . e($label) . '</label>'
        . '<div class="field has-addons mb-0">'
        . '<div class="control is-expanded"><input' . html_attributes($attrs) . '></div>'
        . '<div class="control"><button type="button" class="button password-toggle" '
        . 'data-toggle-password="' . e($name) . '" aria-controls="' . e($name) . '" aria-pressed="false">Show</button></div>'
        . '</div>'
        . $helpHtml
        . field_error($name, $errors)
        . '</div>';
}

/**
 * Error box at the top of a form.
 *
 * @param array<string, string> $errors Errors.
 * @return string
 */
function form_error_box(array $errors): string
{
    if (!isset($errors['form'])) {
        return '';
    }

    return '<div class="notification is-danger is-light" role="alert">' . e($errors['form']) . '</div>';
}
