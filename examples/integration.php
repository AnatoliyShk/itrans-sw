<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use DocumentValidation\ValueObjects\Document;
use DocumentValidation\ValueObjects\DocumentId;
use DocumentValidation\Services\DocumentValidator;
use DocumentValidation\Rules\AllowedMetadataValuesRule;
use DocumentValidation\Rules\MaxDocumentSizeRule;
use DocumentValidation\Rules\ProhibitedWordsRule;
use DocumentValidation\Rules\RequiredMetadataFieldsRule;
use DocumentValidation\Providers\InMemoryTenantRuleProvider;
use DocumentValidation\Exceptions\UnknownTenantException;
use DocumentValidation\ValueObjects\TenantId;

handle();

function handle(): void
{
    $validator = createValidator();

    foreach (createDocuments() as $document) {
        validateAndPrint($validator, $document);
    }
}

function createValidator(): DocumentValidator
{
    $oneMegabyteLimit = new MaxDocumentSizeRule(1024 * 1024);
    $tenantRules = new InMemoryTenantRuleProvider();

    $tenantRules->register(
        new TenantId('acme-legal'),
        $oneMegabyteLimit,
        new RequiredMetadataFieldsRule('author', 'type'),
        new AllowedMetadataValuesRule('type', ['contract', 'invoice']),
        new ProhibitedWordsRule('confidential', 'draft'),
    );

    $tenantRules->register(
        new TenantId('globex'),
        $oneMegabyteLimit,
        new MaxDocumentSizeRule(50),
    );

    $tenantRules->register(
        new TenantId('initech')
    );

    return new DocumentValidator($tenantRules);
}

/** @return list<Document> */
function createDocuments(): array
{
    return [
        makeDocument('doc-1', 'acme-legal', 'Service agreement between parties.', ['author' => 'Ann', 'type' => 'contract']),
        makeDocument('doc-2', 'acme-legal', 'DRAFT - Confidential terms.', ['type' => 'memo']),
        makeDocument('doc-3', 'globex', str_repeat('x', 51)),
        makeDocument('doc-4', 'initech', 'anything goes, even a draft'),
        makeDocument('doc-5', 'unknown-tenant', 'hello'),
    ];
}

function makeDocument(string $id, string $tenantId, string $content, array $metadata = []): Document
{
    return new Document(new DocumentId($id), new TenantId($tenantId), $content, $metadata);
}

function validateAndPrint(DocumentValidator $validator, Document $document): void
{
    try {
        $result = $validator->validate($document);
    } catch (UnknownTenantException $e) {
        printf("%-10s %s: %s\n", '[REJECTED]', $document->id->value, $e->getMessage());

        return;
    }

    $status = $result->isValid() ? '[VALID]' : '[INVALID]';
    printf("%-10s %s (tenant %s)\n", $status, $document->id->value, $document->tenantId->value);

    foreach ($result->errors() as $error) {
        printf("%-10s - %s\n", '', $error);
    }
}
