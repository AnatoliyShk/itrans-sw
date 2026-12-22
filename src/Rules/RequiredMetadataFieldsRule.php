<?php

declare(strict_types=1);

namespace DocumentValidation\Rules;

use DocumentValidation\ValueObjects\Document;
use DocumentValidation\ValueObjects\ValidationResult;
use DocumentValidation\Contracts\ValidationRule;
use InvalidArgumentException;

/**
 * Requires metadata keys to be present with a meaningful value
 */
final readonly class RequiredMetadataFieldsRule implements ValidationRule
{
    /** @var list<string> */
    private array $requiredFields;

    public function __construct(string ...$requiredFields)
    {
        if ($requiredFields === []) {
            throw new InvalidArgumentException('At least one required metadata field must be given.');
        }
        $requiredFields = array_map(mb_trim(...), $requiredFields);
        if (in_array('', $requiredFields, true)) {
            throw new InvalidArgumentException('Required metadata field names must not be empty.');
        }

        $this->requiredFields = array_values(array_unique($requiredFields));
    }

    #[\Override]
    #[\NoDiscard]
    public function validate(Document $document): ValidationResult
    {
        $missing = array_filter(
            $this->requiredFields,
            static fn (string $field): bool => self::isBlank($document->metadata[$field] ?? null),
        );

        return $missing === []
            ? ValidationResult::valid()
            : ValidationResult::invalid(...array_map(
                static fn (string $field): string => sprintf('Required metadata field "%s" is missing or empty.', $field),
                $missing,
            ));
    }

    private static function isBlank(mixed $value): bool
    {
        return $value === null || (is_string($value) && mb_trim($value) === '');
    }
}
