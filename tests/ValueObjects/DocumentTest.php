<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\ValueObjects;

use DocumentValidation\Tests\DocumentFactory;
use DocumentValidation\ValueObjects\Document;
use DocumentValidation\ValueObjects\DocumentId;
use DocumentValidation\ValueObjects\TenantId;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DocumentTest extends TestCase
{
    public function testExposesItsData(): void
    {
        $document = DocumentFactory::create('hello', ['author' => 'Ann'], tenantId: 'tenant-a', documentId: 'doc-1');

        self::assertSame('doc-1', $document->id->value);
        self::assertSame('tenant-a', $document->tenantId->value);
        self::assertSame('hello', $document->content);
        self::assertSame(['author' => 'Ann'], $document->metadata);
    }

    public function testSwappedIdsAreRejectedByTheTypeSystem(): void
    {
        $this->expectException(\TypeError::class);

        new Document(new TenantId('tenant-a'), new DocumentId('doc-1'), 'hello');
    }

    public function testSizeIsMeasuredInBytesNotCharacters(): void
    {
        self::assertSame(2, DocumentFactory::create('é')->sizeInBytes());
    }

    public function testRejectsListMetadata(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentFactory::create(metadata: ['oops']);
    }

    public function testAcceptsEmptyMetadata(): void
    {
        // Not the factory: it always passes metadata, and this checks the constructor's default.
        self::assertSame([], new Document(new DocumentId('d'), new TenantId('t'), 'content')->metadata);
    }
}
