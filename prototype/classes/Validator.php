<?php
/**
 * Server-side form validation.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Checks submitted form data against rules and collects error messages.
 *
 * Each rule method returns $this, so rules can be chained:
 *
 *     $v = new Validator($input);
 *     $v->required('email', 'Email')->email('email');
 *     if ($v->passes()) { ... }
 *
 * Only the FIRST error of each field is kept: once a field has failed one
 * rule, later rules for that field are skipped (no "Email is required"
 * followed by "Email is not valid" for the same empty box).
 *
 * This is the security check: JavaScript validation in the browser can be
 * switched off or bypassed, so every rule is checked again here.
 */
final class Validator
{
    /** @var array<string, string> Error message per field name. */
    private array $errors = [];

    /**
     * @param array<string, string> $data Prepared form values (already trimmed where appropriate).
     */
    public function __construct(private array $data)
    {
    }

    /**
     * The field must not be empty.
     *
     * @param string $field Field name.
     * @param string $label Human-readable name used in the message.
     * @return self
     */
    public function required(string $field, string $label): self
    {
        if (!$this->hasError($field) && $this->value($field) === '') {
            $this->errors[$field] = "{$label} is required.";
        }

        return $this;
    }

    /**
     * The field must be a valid email address (PHP's built-in email filter).
     *
     * @param string $field Field name.
     * @return self
     */
    public function email(string $field): self
    {
        if (!$this->hasError($field) && filter_var($this->value($field), FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field] = 'Enter a valid email address, e.g. name@example.com.';
        }

        return $this;
    }

    /**
     * The field's length (in characters) must be between $min and $max.
     *
     * @param string $field Field name.
     * @param int    $min   Minimum length.
     * @param int    $max   Maximum length.
     * @param string $label Human-readable name used in the message.
     * @return self
     */
    public function length(string $field, int $min, int $max, string $label): self
    {
        $length = mb_strlen($this->value($field));

        if (!$this->hasError($field) && ($length < $min || $length > $max)) {
            $this->errors[$field] = "{$label} must be between {$min} and {$max} characters.";
        }

        return $this;
    }

    /**
     * The field must match a regular expression.
     *
     * @param string $field   Field name.
     * @param string $regex   PCRE pattern, e.g. '/^[A-Za-z0-9_]+$/'.
     * @param string $message Message to show if it does not match.
     * @return self
     */
    public function pattern(string $field, string $regex, string $message): self
    {
        if (!$this->hasError($field) && preg_match($regex, $this->value($field)) !== 1) {
            $this->errors[$field] = $message;
        }

        return $this;
    }

    /**
     * The field must be identical to another field (e.g. confirm password).
     *
     * @param string $field      Field name.
     * @param string $otherField Field it must equal.
     * @param string $message    Message to show if they differ.
     * @return self
     */
    public function matches(string $field, string $otherField, string $message): self
    {
        if (!$this->hasError($field) && $this->value($field) !== $this->value($otherField)) {
            $this->errors[$field] = $message;
        }

        return $this;
    }

    /**
     * The field must be one of the allowed values (e.g. a <select>).
     * Never trust that a dropdown can only send its own options:
     * anyone can edit the HTML or send a request without the form.
     *
     * @param string   $field   Field name.
     * @param string[] $allowed Allowed values.
     * @param string   $message Message to show otherwise.
     * @return self
     */
    public function inList(string $field, array $allowed, string $message): self
    {
        if (!$this->hasError($field) && !in_array($this->value($field), $allowed, true)) {
            $this->errors[$field] = $message;
        }

        return $this;
    }

    /**
     * Add a custom error (for checks that need the database, like
     * "email already registered"). Keeps an existing error if there is one.
     *
     * @param string $field   Field name (or "form" for a general error).
     * @param string $message Error message.
     * @return self
     */
    public function addError(string $field, string $message): self
    {
        if (!$this->hasError($field)) {
            $this->errors[$field] = $message;
        }

        return $this;
    }

    /**
     * Has this field already failed a rule?
     *
     * @param string $field Field name.
     * @return bool True if it has an error.
     */
    public function hasError(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    /**
     * Did every rule pass?
     *
     * @return bool True if there are no errors.
     */
    public function passes(): bool
    {
        return $this->errors === [];
    }

    /**
     * All error messages, keyed by field name.
     *
     * @return array<string, string> Errors.
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Read a field value (empty string if missing).
     *
     * @param string $field Field name.
     * @return string Value.
     */
    private function value(string $field): string
    {
        return $this->data[$field] ?? '';
    }
}
