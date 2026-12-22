<?php

declare(strict_types=1);

namespace DocumentValidation\Providers;

use DocumentValidation\Contracts\TenantRuleProvider;
use DocumentValidation\Contracts\ValidationRule;
use DocumentValidation\Exceptions\UnknownTenantException;
use DocumentValidation\ValueObjects\TenantId;

/**
 * Tenant configuration held in memory.
 */
final class InMemoryTenantRuleProvider implements TenantRuleProvider
{
    /** @var array<string, list<ValidationRule>> */
    private array $rulesByTenant = [];

    public function register(TenantId $tenantId, ValidationRule ...$rules): self
    {
        $this->rulesByTenant[$tenantId->value] = array_values($rules);

        return $this;
    }

    #[\Override]
    public function rulesFor(TenantId $tenantId): array
    {
        return $this->rulesByTenant[$tenantId->value] ?? throw UnknownTenantException::forTenant($tenantId);
    }
}
