<?php

declare(strict_types=1);

namespace DocumentValidation\ValueObjects;

use InvalidArgumentException;

final readonly class ValidationResult
{
    private array $errors;

    private function __construct(array $errors)
    {
        $this->errors = array_values($errors);
    }

    public static function valid(): self
    {
        return new self([]);
    }

    public static function invalid(string $error, string ...$moreErrors): self
    {
        $errors = [$error, ...$moreErrors];
        if (array_any($errors, static fn (string $message): bool => mb_trim($message) === '')) {
            throw new InvalidArgumentException('Validation error messages must not be empty.');
        }

        return new self($errors);
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    #[\NoDiscard('ValidationResult is immutable: combine() returns a new result.')]
    public static function combine(self ...$results): self
    {
        return new self(array_merge(...array_map(static fn (self $result): array => $result->errors, $results)));
    }
}
