<?php

declare(strict_types=1);

namespace DocumentValidation\Exceptions;

use DocumentValidation\ValueObjects\TenantId;
use RuntimeException;

final class UnknownTenantException extends RuntimeException
{
    public static function forTenant(TenantId $tenantId): self
    {
        return new self(sprintf(
            'No validation configuration found for tenant "%s".',
            mb_strimwidth($tenantId->value, 0, 50, '…', 'UTF-8'),
        ));
    }
}
