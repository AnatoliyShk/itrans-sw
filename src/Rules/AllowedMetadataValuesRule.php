<?php

declare(strict_types=1);

namespace DocumentValidation\Rules;

use DocumentValidation\ValueObjects\Document;
use DocumentValidation\ValueObjects\ValidationResult;
use DocumentValidation\Contracts\ValidationRule;
use InvalidArgumentException;

/**
 * Restricts a metadata field to an allow list
 */
final readonly class AllowedMetadataValuesRule implements ValidationRule
{
    private string $field;

    /** @var list<scalar> */
    private array $allowedValues;

    /**
     * @param list<scalar> $allowedValues
     */
    public function __construct(string $field, array $allowedValues)
    {
        // Trimmed because a stray space would match no field, and an absent field passes.
        $field = mb_trim($field);
        if ($field === '') {
            throw new InvalidArgumentException('Metadata field name must not be empty.');
        }
        if ($allowedValues === []) {
            throw new InvalidArgumentException('At least one allowed value must be given.');
        }
        if (!array_all($allowedValues, static fn (mixed $value): bool => is_scalar($value))) {
            throw new InvalidArgumentException('Allowed metadata values must be scalars.');
        }

        $this->field = $field;
        $this->allowedValues = array_values($allowedValues);
    }

    #[\Override]
    #[\NoDiscard]
    public function validate(Document $document): ValidationResult
    {
        if (!array_key_exists($this->field, $document->metadata)) {
            return ValidationResult::valid();
        }

        $value = $document->metadata[$this->field];

        return in_array($value, $this->allowedValues, true)
            ? ValidationResult::valid()
            : ValidationResult::invalid(sprintf(
                'Metadata field "%s" has value %s; allowed values are: %s.',
                $this->field,
                self::describe($value),
                implode(', ', array_map(self::describe(...), $this->allowedValues)),
            ));
    }

    private static function describe(mixed $value): string
    {
        // Strings are user input: cap the length, and mb_strimwidth also replaces invalid UTF-8 so json_encode cannot fail.
        // json_encode is not used for other scalars because it fails on INF/NAN.
        return match (true) {
            is_string($value) => (string) json_encode(mb_strimwidth($value, 0, 50, '…', 'UTF-8'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            is_scalar($value) || $value === null => var_export($value, true),
            default => get_debug_type($value),
        };
    }
}
