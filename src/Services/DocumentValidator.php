<?php

declare(strict_types=1);

namespace DocumentValidation\Services;

use DocumentValidation\Contracts\TenantRuleProvider;
use DocumentValidation\Exceptions\UnknownTenantException;
use DocumentValidation\ValueObjects\Document;
use DocumentValidation\ValueObjects\ValidationResult;

/**
 * Resolves the tenant's rules and runs all of them, collecting every error
 */
final readonly class DocumentValidator
{
    public function __construct(private TenantRuleProvider $ruleProvider)
    {
    }

    #[\NoDiscard]
    public function validate(Document $document): ValidationResult
    {
        $results = [];
        foreach ($this->ruleProvider->rulesFor($document->tenantId) as $rule) {
            $results[] = $rule->validate($document);
        }

        return ValidationResult::combine(...$results);
    }
}
