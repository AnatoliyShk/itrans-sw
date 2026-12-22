<?php

declare(strict_types=1);

namespace DocumentValidation\Tests;

use DocumentValidation\ValueObjects\Document;
use DocumentValidation\ValueObjects\DocumentId;
use DocumentValidation\ValueObjects\TenantId;

final class DocumentFactory
{
    /** @param array<string, mixed> $metadata */
    public static function create(
        string $content = 'content',
        array $metadata = [],
        string $tenantId = 'tenant',
        string $documentId = 'document',
    ): Document {
        return new Document(new DocumentId($documentId), new TenantId($tenantId), $content, $metadata);
    }
}
