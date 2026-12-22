<?php

declare(strict_types=1);

namespace DocumentValidation\Contracts;

use DocumentValidation\ValueObjects\Document;
use DocumentValidation\ValueObjects\ValidationResult;

/**
 * Every rule is a small, stateless, independently testable check.
 * New rules are added by implementing this interface.
 */
interface ValidationRule
{
    public function validate(Document $document): ValidationResult;
}
