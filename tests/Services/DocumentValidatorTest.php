<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Services;

use DocumentValidation\ValueObjects\Document;
use DocumentValidation\Services\DocumentValidator;
use DocumentValidation\Rules\MaxDocumentSizeRule;
use DocumentValidation\Rules\ProhibitedWordsRule;
use DocumentValidation\Rules\RequiredMetadataFieldsRule;
use DocumentValidation\Providers\InMemoryTenantRuleProvider;
use DocumentValidation\Tests\DocumentFactory;
use DocumentValidation\Exceptions\UnknownTenantException;
use DocumentValidation\ValueObjects\ValidationResult;
use DocumentValidation\Contracts\ValidationRule;
use DocumentValidation\ValueObjects\TenantId;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DocumentValidatorTest extends TestCase
{
    public function testPassesWhenAllTenantRulesPass(): void
    {
        $validator = new DocumentValidator(new InMemoryTenantRuleProvider()->register(
            new TenantId('acme'),
            new MaxDocumentSizeRule(100),
            new RequiredMetadataFieldsRule('author'),
        ));

        $result = $validator->validate(DocumentFactory::create('short', ['author' => 'Ann'], tenantId: 'acme'));

        self::assertTrue($result->isValid());
    }

    public function testCollectsErrorsFromEveryFailingRuleInRuleOrder(): void
    {
        $validator = new DocumentValidator(new InMemoryTenantRuleProvider()->register(
            new TenantId('acme'),
            new MaxDocumentSizeRule(3),
            new RequiredMetadataFieldsRule('author'),
            new ProhibitedWordsRule('secret'),
        ));

        $result = $validator->validate(DocumentFactory::create('top secret', tenantId: 'acme'));

        self::assertFalse($result->isValid());
        self::assertCount(3, $result->errors());
        self::assertStringContainsString('exceeds', $result->errors()[0]);
        self::assertStringContainsString('author', $result->errors()[1]);
        self::assertStringContainsString('secret', $result->errors()[2]);
    }

    public function testUsesOnlyTheRulesOfTheDocumentsTenant(): void
    {
        $validator = new DocumentValidator(new InMemoryTenantRuleProvider()
            ->register(new TenantId('strict'), new ProhibitedWordsRule('draft'))
            ->register(new TenantId('lenient')));

        self::assertFalse($validator->validate(DocumentFactory::create('draft', tenantId: 'strict'))->isValid());
        self::assertTrue($validator->validate(DocumentFactory::create('draft', tenantId: 'lenient'))->isValid());
    }

    public function testUnknownTenantFailsClosed(): void
    {
        $validator = new DocumentValidator(new InMemoryTenantRuleProvider());

        $this->expectException(UnknownTenantException::class);

        (void) $validator->validate(DocumentFactory::create('content', tenantId: 'ghost'));
    }

    public function testExceptionsFromRulesAreNotSwallowed(): void
    {
        $broken = new class () implements ValidationRule {
            public function validate(Document $document): ValidationResult
            {
                throw new RuntimeException('rule crashed');
            }
        };
        $validator = new DocumentValidator(new InMemoryTenantRuleProvider()->register(new TenantId('acme'), $broken));

        $this->expectExceptionMessage('rule crashed');

        (void) $validator->validate(DocumentFactory::create('content', tenantId: 'acme'));
    }
}
