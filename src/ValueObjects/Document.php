<?php

declare(strict_types=1);

namespace DocumentValidation\ValueObjects;

use InvalidArgumentException;

/**
 * Immutable value object for an uploaded document.
 *
 * The tenant id decides which rules apply, so take it from the authenticated session, never
 * from the upload: otherwise a client could pick the tenant with the loosest rules.
 */
final readonly class Document
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public DocumentId $id,
        public TenantId $tenantId,
        public string $content,
        public array $metadata = [],
    ) {
        if ($metadata !== [] && array_is_list($metadata)) {
            throw new InvalidArgumentException('Document metadata must be a map of field names to values, not a list.');
        }
    }

    public function sizeInBytes(): int
    {
        return strlen($this->content);
    }
}
