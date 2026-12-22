<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rules;

use DocumentValidation\Rules\MaxDocumentSizeRule;
use DocumentValidation\Tests\DocumentFactory;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MaxDocumentSizeRuleTest extends TestCase
{
    public function testAcceptsContentExactlyAtTheLimit(): void
    {
        self::assertTrue(new MaxDocumentSizeRule(5)->validate(DocumentFactory::create('12345'))->isValid());
    }

    public function testRejectsContentOneByteOverTheLimit(): void
    {
        $result = new MaxDocumentSizeRule(5)->validate(DocumentFactory::create('123456'));

        self::assertSame(['Document size of 6 bytes exceeds the maximum of 5 bytes.'], $result->errors());
    }

    public function testCountsMultibyteCharactersAsBytes(): void
    {
        self::assertFalse(new MaxDocumentSizeRule(3)->validate(DocumentFactory::create('ééé'))->isValid());
    }

    public function testZeroLimitAllowsOnlyEmptyContent(): void
    {
        $rule = new MaxDocumentSizeRule(0);

        self::assertTrue($rule->validate(DocumentFactory::create(''))->isValid());
        self::assertFalse($rule->validate(DocumentFactory::create('x'))->isValid());
    }

    public function testRejectsNegativeLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MaxDocumentSizeRule(-1);
    }
}
