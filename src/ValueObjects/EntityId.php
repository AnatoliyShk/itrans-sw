<?php

declare(strict_types=1);

namespace DocumentValidation\ValueObjects;

use InvalidArgumentException;

/**
 * Base for identifier types. Each id is its own final subclass
 */
abstract readonly class EntityId
{
    // final so a subclass cannot skip the blank check.
    final public function __construct(public string $value)
    {
        if (mb_trim($value) === '') {
            throw new InvalidArgumentException(sprintf('%s must not be empty.', new \ReflectionClass($this)->getShortName()));
        }
    }
}
