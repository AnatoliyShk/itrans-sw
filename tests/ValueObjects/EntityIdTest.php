<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\ValueObjects;

use DocumentValidation\ValueObjects\DocumentId;
use DocumentValidation\ValueObjects\TenantId;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EntityIdTest extends TestCase
{
    #[DataProvider('blankIdentifiers')]
    public function testRejectsBlankValue(string $class, string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->expectExceptionMessage(substr(strrchr($class, '\\'), 1) . ' must not be empty.');

        new $class($value);
    }

    public static function blankIdentifiers(): iterable
    {
        yield 'empty document id' => [DocumentId::class, ''];
        yield 'whitespace document id' => [DocumentId::class, '  '];
        yield 'empty tenant id' => [TenantId::class, ''];
        yield 'whitespace tenant id' => [TenantId::class, "\t"];
        yield 'no-break space tenant id' => [TenantId::class, "\u{00A0}"];
    }

    public function testKeepsValueAsGiven(): void
    {
        self::assertSame('Acme ', new TenantId('Acme ')->value);
        self::assertSame('doc-1', new DocumentId('doc-1')->value);
    }
}
