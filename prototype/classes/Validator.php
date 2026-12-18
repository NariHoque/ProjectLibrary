<?php
/**
 * Server-side form validation.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Checks form values and collects errors (one per field).
 * Rules can be chained, e.g. $v->required('email', 'Email')->email('email');
 */
final class Validator
{
    /** @var array<string, string> Errors by field name. */
    private array $errors = [];

    /**
     * @param array<string, string> $data Form values.
     */
    public function __construct(private array $data)
    {
    }

    /**
     * Field must not be empty.
     *
     * @param string $field Field name.
     * @param string $label Name shown in the message.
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
     * Field must be a valid email.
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
     * Field length must be between min and max.
     *
     * @param string $field Field name.
     * @param int    $min   Minimum length.
     * @param int    $max   Maximum length.
     * @param string $label Name shown in the message.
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
     * Field must match a regex.
     *
     * @param string $field   Field name.
     * @param string $regex   Pattern.
     * @param string $message Error message.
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
     * Field must equal another field.
     *
     * @param string $field      Field name.
     * @param string $otherField Other field.
     * @param string $message    Error message.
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
     * Field must be one of the allowed values.
     *
     * @param string   $field   Field name.
     * @param string[] $allowed Allowed values.
     * @param string   $message Error message.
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
     * Adds a custom error.
     *
     * @param string $field   Field name, or "form".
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
     * Does this field have an error?
     *
     * @param string $field Field name.
     * @return bool
     */
    public function hasError(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    /**
     * Did everything pass?
     *
     * @return bool
     */
    public function passes(): bool
    {
        return $this->errors === [];
    }

    /**
     * All errors.
     *
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Gets a field value ('' if missing).
     *
     * @param string $field Field name.
     * @return string
     */
    private function value(string $field): string
    {
        return $this->data[$field] ?? '';
    }
}
