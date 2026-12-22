<?php

declare(strict_types=1);

namespace DocumentValidation\Contracts;

use DocumentValidation\Exceptions\UnknownTenantException;
use DocumentValidation\ValueObjects\TenantId;

interface TenantRuleProvider
{
    /**
     * @return list<ValidationRule>
     *
     * @throws UnknownTenantException
     */
    public function rulesFor(TenantId $tenantId): array;
}
