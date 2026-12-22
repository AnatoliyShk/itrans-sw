<?php

declare(strict_types=1);

namespace DocumentValidation\Rules;

use DocumentValidation\ValueObjects\Document;
use DocumentValidation\ValueObjects\ValidationResult;
use DocumentValidation\Contracts\ValidationRule;
use InvalidArgumentException;

/** Limits content size in bytes */
final readonly class MaxDocumentSizeRule implements ValidationRule
{
    public function __construct(private int $maxBytes)
    {
        if ($maxBytes < 0) {
            throw new InvalidArgumentException('Maximum document size must not be negative.');
        }
    }

    #[\Override]
    #[\NoDiscard]
    public function validate(Document $document): ValidationResult
    {
        $size = $document->sizeInBytes();

        return $size <= $this->maxBytes
            ? ValidationResult::valid()
            : ValidationResult::invalid(sprintf(
                'Document size of %d bytes exceeds the maximum of %d bytes.',
                $size,
                $this->maxBytes,
            ));
    }
}
