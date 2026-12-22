<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rules;

use DocumentValidation\Rules\AllowedMetadataValuesRule;
use DocumentValidation\Tests\DocumentFactory;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AllowedMetadataValuesRuleTest extends TestCase
{
    private AllowedMetadataValuesRule $rule;

    protected function setUp(): void
    {
        $this->rule = new AllowedMetadataValuesRule('type', ['invoice', 'contract']);
    }

    public function testAcceptsAllowedValue(): void
    {
        self::assertTrue($this->rule->validate(DocumentFactory::create(metadata: ['type' => 'invoice']))->isValid());
    }

    public function testRejectsOtherValue(): void
    {
        $result = $this->rule->validate(DocumentFactory::create(metadata: ['type' => 'memo']));

        self::assertSame(
            ['Metadata field "type" has value "memo"; allowed values are: "invoice", "contract".'],
            $result->errors(),
        );
    }

    public function testAbsentFieldPasses(): void
    {
        self::assertTrue($this->rule->validate(DocumentFactory::create(metadata: []))->isValid());
    }

    public function testComparisonIsStrict(): void
    {
        $rule = new AllowedMetadataValuesRule('version', [1, 2]);

        self::assertTrue($rule->validate(DocumentFactory::create(metadata: ['version' => 1]))->isValid());
        self::assertFalse($rule->validate(DocumentFactory::create(metadata: ['version' => '1']))->isValid());
    }

    public function testNonScalarValueIsDescribedByType(): void
    {
        $result = $this->rule->validate(DocumentFactory::create(metadata: ['type' => ['invoice']]));

        self::assertStringContainsString('has value array', $result->errors()[0]);
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function hardToPrintValues(): iterable
    {
        yield 'invalid UTF-8' => ["\xC3\x28", 'has value "?(";'];
        yield 'slash' => ['image/png', 'has value "image/png";'];
        yield 'infinity' => [INF, 'has value INF;'];
        yield 'not a number' => [NAN, 'has value NAN;'];
        yield 'boolean' => [false, 'has value false;'];
        yield 'null' => [null, 'has value NULL;'];
    }

    #[DataProvider('hardToPrintValues')]
    public function testErrorMessageShowsHardToPrintValues(mixed $value, string $expected): void
    {
        $result = $this->rule->validate(DocumentFactory::create(metadata: ['type' => $value]));

        self::assertStringContainsString($expected, $result->errors()[0]);
    }

    public function testLongValuesAreCutInTheErrorMessage(): void
    {
        $result = $this->rule->validate(DocumentFactory::create(metadata: ['type' => str_repeat('a', 10_000)]));

        self::assertStringContainsString('has value "' . str_repeat('a', 49) . '…";', $result->errors()[0]);
    }

    public function testRejectsEmptyAllowList(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AllowedMetadataValuesRule('type', []);
    }

    public function testRejectsNonScalarAllowedValue(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AllowedMetadataValuesRule('type', [['nested']]);
    }

    public function testSpacesAroundTheFieldNameDoNotDisableTheRule(): void
    {
        $rule = new AllowedMetadataValuesRule(' type ', ['invoice']);

        self::assertFalse($rule->validate(DocumentFactory::create(metadata: ['type' => 'memo']))->isValid());
    }

    public function testRejectsBlankFieldName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AllowedMetadataValuesRule('', ['x']);
    }
}
