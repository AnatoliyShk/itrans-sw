<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Providers;

use DocumentValidation\Exceptions\UnknownTenantException;
use DocumentValidation\Rules\MaxDocumentSizeRule;
use DocumentValidation\ValueObjects\TenantId;
use DocumentValidation\Providers\InMemoryTenantRuleProvider;
use PHPUnit\Framework\TestCase;

final class InMemoryTenantRuleProviderTest extends TestCase
{
    public function testReturnsRulesRegisteredForTenant(): void
    {
        $rule = new MaxDocumentSizeRule(10);
        $provider = new InMemoryTenantRuleProvider()->register(new TenantId('acme'), $rule);

        self::assertSame([$rule], $provider->rulesFor(new TenantId('acme')));
    }

    public function testTenantRegisteredWithNoRulesGetsEmptyList(): void
    {
        $provider = new InMemoryTenantRuleProvider()->register(new TenantId('acme'));

        self::assertSame([], $provider->rulesFor(new TenantId('acme')));
    }

    public function testReRegisteringReplacesRules(): void
    {
        $second = new MaxDocumentSizeRule(20);
        $provider = new InMemoryTenantRuleProvider()
            ->register(new TenantId('acme'), new MaxDocumentSizeRule(10))
            ->register(new TenantId('acme'), $second);

        self::assertSame([$second], $provider->rulesFor(new TenantId('acme')));
    }

    public function testTenantIdsAreCaseSensitive(): void
    {
        $provider = new InMemoryTenantRuleProvider()->register(new TenantId('acme'));

        $this->expectException(UnknownTenantException::class);

        $provider->rulesFor(new TenantId('ACME'));
    }

    public function testUnknownTenantThrows(): void
    {
        $this->expectException(UnknownTenantException::class);
        $this->expectExceptionMessage('"ghost"');

        new InMemoryTenantRuleProvider()->rulesFor(new TenantId('ghost'));
    }

    public function testUnknownTenantMessageCutsLongIds(): void
    {
        try {
            new InMemoryTenantRuleProvider()->rulesFor(new TenantId(str_repeat('x', 10_000)));
            self::fail('Expected UnknownTenantException.');
        } catch (UnknownTenantException $e) {
            self::assertLessThan(100, mb_strlen($e->getMessage()));
        }
    }
}
