<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\ValueObjects;

use DocumentValidation\ValueObjects\ValidationResult;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ValidationResultTest extends TestCase
{
    public function testValidResultHasNoErrors(): void
    {
        $result = ValidationResult::valid();

        self::assertTrue($result->isValid());
        self::assertSame([], $result->errors());
    }

    public function testInvalidResultCarriesAllErrors(): void
    {
        $result = ValidationResult::invalid('first', 'second');

        self::assertFalse($result->isValid());
        self::assertSame(['first', 'second'], $result->errors());
    }

    public function testCombineKeepsErrorsInOrderAndLeavesInputsUnchanged(): void
    {
        $a = ValidationResult::invalid('a1', 'a2');
        $b = ValidationResult::invalid('b');

        $combined = ValidationResult::combine($a, ValidationResult::valid(), $b);

        self::assertSame(['a1', 'a2', 'b'], $combined->errors());
        self::assertSame(['a1', 'a2'], $a->errors());
    }

    public function testCombiningValidResultsStaysValid(): void
    {
        self::assertTrue(ValidationResult::combine(ValidationResult::valid(), ValidationResult::valid())->isValid());
    }

    public function testCombiningNothingIsValid(): void
    {
        self::assertTrue(ValidationResult::combine()->isValid());
    }

    public function testRejectsBlankFirstError(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ValidationResult::invalid('');
    }

    public function testRejectsBlankFurtherError(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ValidationResult::invalid('Too big.', "  ");
    }
}
