<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rules;

use DocumentValidation\Rules\RequiredMetadataFieldsRule;
use DocumentValidation\Tests\DocumentFactory;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequiredMetadataFieldsRuleTest extends TestCase
{
    public function testPassesWhenAllFieldsPresent(): void
    {
        $rule = new RequiredMetadataFieldsRule('author', 'type');

        self::assertTrue($rule->validate(DocumentFactory::create(metadata: ['author' => 'Ann', 'type' => 'invoice']))->isValid());
    }

    public function testReportsEachMissingFieldSeparately(): void
    {
        $result = new RequiredMetadataFieldsRule('author', 'type', 'lang')->validate(DocumentFactory::create(metadata: ['type' => 'x']));

        self::assertSame([
            'Required metadata field "author" is missing or empty.',
            'Required metadata field "lang" is missing or empty.',
        ], $result->errors());
    }

    public function testDuplicateFieldNamesAreReportedOnce(): void
    {
        $result = new RequiredMetadataFieldsRule('author', 'author')->validate(DocumentFactory::create(metadata: []));

        self::assertCount(1, $result->errors());
    }

    #[DataProvider('blankValues')]
    public function testBlankValuesCountAsMissing(mixed $value): void
    {
        self::assertFalse(new RequiredMetadataFieldsRule('author')->validate(DocumentFactory::create(metadata: ['author' => $value]))->isValid());
    }

    /** @return iterable<string, array{mixed}> */
    public static function blankValues(): iterable
    {
        yield 'null' => [null];
        yield 'empty string' => [''];
        yield 'whitespace' => ['   '];
        yield 'no-break space' => ["\u{00A0}"];
    }

    #[DataProvider('falsyButRealValues')]
    public function testFalsyButRealValuesCountAsPresent(mixed $value): void
    {
        self::assertTrue(new RequiredMetadataFieldsRule('flag')->validate(DocumentFactory::create(metadata: ['flag' => $value]))->isValid());
    }

    /** @return iterable<string, array{mixed}> */
    public static function falsyButRealValues(): iterable
    {
        yield 'zero' => [0];
        yield 'string zero' => ['0'];
        yield 'false' => [false];
        yield 'empty array' => [[]];
    }

    public function testRequiresAtLeastOneField(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RequiredMetadataFieldsRule();
    }

    public function testSpacesAroundAFieldNameAreIgnored(): void
    {
        $rule = new RequiredMetadataFieldsRule(' author ');

        self::assertTrue($rule->validate(DocumentFactory::create(metadata: ['author' => 'Ann']))->isValid());
    }

    public function testRejectsBlankFieldName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RequiredMetadataFieldsRule('author', ' ');
    }
}
