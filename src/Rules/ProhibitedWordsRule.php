<?php

declare(strict_types=1);

namespace DocumentValidation\Rules;

use DocumentValidation\ValueObjects\Document;
use DocumentValidation\ValueObjects\ValidationResult;
use DocumentValidation\Contracts\ValidationRule;
use InvalidArgumentException;

/**
 * Rejects content containing any prohibited word
 */
final readonly class ProhibitedWordsRule implements ValidationRule
{
    /** @var list<string> */
    private array $words;

    public function __construct(string ...$words)
    {
        if ($words === []) {
            throw new InvalidArgumentException('At least one prohibited word must be given.');
        }

        $normalized = [];
        foreach ($words as $word) {
            if (!mb_check_encoding($word, 'UTF-8')) {
                throw new InvalidArgumentException('Prohibited words must be valid UTF-8.');
            }
            $word = preg_replace('/\s+/u', ' ', mb_trim($word));
            if ($word === '') {
                throw new InvalidArgumentException('Prohibited words must not be empty.');
            }
            $normalized[mb_strtolower($word, 'UTF-8')] = $word;
        }

        $this->words = array_values($normalized);
    }

    #[\Override]
    #[\NoDiscard]
    public function validate(Document $document): ValidationResult
    {
        if (!mb_check_encoding($document->content, 'UTF-8')) {
            return ValidationResult::invalid('Document content is not valid UTF-8 and cannot be checked for prohibited words.');
        }

        $found = array_filter(
            $this->words,
            static fn (string $word): bool => preg_match(self::patternFor($word), $document->content) !== 0,
        );

        return $found === []
            ? ValidationResult::valid()
            : ValidationResult::invalid(sprintf(
                'Document content contains prohibited words: %s.',
                implode(', ', array_map(static fn (string $w): string => sprintf('"%s"', $w), $found)),
            ));
    }

    /**
     * Lookarounds instead of \b so word boundaries respect Unicode letters and digits, and so
     * an underscore does not hide a word.
     * \p{M} covers accents stored as a separate character, so neither "cafe" nor "clair" matches inside "café" or "éclair" in that form.
     * Whitespace inside a phrase matches any whitespace run, so "top  secret" or a line break cannot bypass "top secret".
     */
    private static function patternFor(string $word): string
    {
        $literal = str_replace(' ', '\s+', preg_quote($word, '/'));

        // Many emoji end with U+FE0F or U+20E3, which count as marks but are not part of a word.
        $wordCharacter = '(?![\x{FE0F}\x{20E3}])[\p{L}\p{M}\p{N}]';

        return '/(?<!' . $wordCharacter . ')' . $literal . '(?!' . $wordCharacter . ')/iu';
    }
}
