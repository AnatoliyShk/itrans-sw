<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rules;

use DocumentValidation\Rules\ProhibitedWordsRule;
use DocumentValidation\Tests\DocumentFactory;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProhibitedWordsRuleTest extends TestCase
{
    public function testPassesCleanContent(): void
    {
        self::assertTrue(new ProhibitedWordsRule('secret')->validate(DocumentFactory::create('all public'))->isValid());
    }

    #[DataProvider('matchingContent')]
    public function testDetectsProhibitedWord(string $content): void
    {
        self::assertFalse(new ProhibitedWordsRule('secret')->validate(DocumentFactory::create($content))->isValid());
    }

    /** @return iterable<string, array{string}> */
    public static function matchingContent(): iterable
    {
        yield 'exact' => ['secret'];
        yield 'uppercase' => ['SECRET plans'];
        yield 'mixed case' => ['a SeCrEt'];
        yield 'punctuation around' => ['(secret).'];
        yield 'start of line' => ["line\nsecret"];
        yield 'underscores around' => ['_secret_'];
        yield 'underscore joined' => ['secret_key'];
        yield 'emoji before' => ["\u{2764}\u{FE0F}secret"];
        yield 'emoji after' => ["secret\u{2764}\u{FE0F}"];
        yield 'emoji mark after' => ["secret\u{FE0F}"];
        yield 'keycap emoji before' => ["1\u{FE0F}\u{20E3}secret"];
    }

    #[DataProvider('nonMatchingContent')]
    public function testDoesNotMatchInsideOtherWords(string $content): void
    {
        self::assertTrue(new ProhibitedWordsRule('secret')->validate(DocumentFactory::create($content))->isValid());
    }

    /** @return iterable<string, array{string}> */
    public static function nonMatchingContent(): iterable
    {
        yield 'prefix' => ['secretary'];
        yield 'suffix' => ['topsecret'];
        yield 'digit joined' => ['secret2'];
        yield 'digit before' => ['2secret'];
        yield 'separate accent before' => ["e\u{301}secret"];
    }

    public function testUnicodeWordsAndBoundaries(): void
    {
        $rule = new ProhibitedWordsRule('Привіт');

        self::assertFalse($rule->validate(DocumentFactory::create('скажи привіт!'))->isValid());
        self::assertTrue($rule->validate(DocumentFactory::create('привітання'))->isValid());
    }

    public function testAccentStoredAsSeparateCharacterIsPartOfTheWord(): void
    {
        $content = DocumentFactory::create("a cafe\u{301} nearby");

        self::assertTrue(new ProhibitedWordsRule('cafe')->validate($content)->isValid());
        self::assertFalse(new ProhibitedWordsRule("cafe\u{301}")->validate($content)->isValid());
    }

    #[DataProvider('phraseSpacings')]
    public function testPhraseMatchesAnyWhitespaceBetweenWords(string $content): void
    {
        self::assertFalse(new ProhibitedWordsRule('top secret')->validate(DocumentFactory::create($content))->isValid());
    }

    /** @return iterable<string, array{string}> */
    public static function phraseSpacings(): iterable
    {
        yield 'single space' => ['a top secret plan'];
        yield 'double space' => ['a top  secret plan'];
        yield 'line break' => ["a top\nsecret plan"];
        yield 'tab' => ["a top\tsecret plan"];
        yield 'no-break space' => ["a top\u{00A0}secret plan"];
    }

    public function testPhraseStillNeedsWhitespaceBetweenWords(): void
    {
        self::assertTrue(new ProhibitedWordsRule('top secret')->validate(DocumentFactory::create('topsecret'))->isValid());
    }

    public function testRegexMetacharactersAreTreatedLiterally(): void
    {
        $rule = new ProhibitedWordsRule('a.b');

        self::assertFalse($rule->validate(DocumentFactory::create('x a.b y'))->isValid());
        self::assertTrue($rule->validate(DocumentFactory::create('x axb y'))->isValid());
    }

    public function testWordMayContainASlash(): void
    {
        self::assertTrue(new ProhibitedWordsRule('and/or')->validate(DocumentFactory::create('and or'))->isValid());
    }

    public function testSpacesAroundAConfiguredWordAreIgnored(): void
    {
        self::assertFalse(new ProhibitedWordsRule(' secret ')->validate(DocumentFactory::create('(secret)'))->isValid());
    }

    public function testListsAllFoundWordsInOneError(): void
    {
        $result = new ProhibitedWordsRule('foo', 'bar', 'baz')->validate(DocumentFactory::create('foo and bar'));

        self::assertSame(['Document content contains prohibited words: "foo", "bar".'], $result->errors());
    }

    public function testCaseInsensitiveDuplicatesAreCollapsed(): void
    {
        $result = new ProhibitedWordsRule('foo', 'FOO')->validate(DocumentFactory::create('foo'));

        self::assertSame(['Document content contains prohibited words: "FOO".'], $result->errors());
    }

    public function testPhrasesDifferingOnlyInSpacingAreCollapsed(): void
    {
        $result = new ProhibitedWordsRule('top secret', 'top  secret')->validate(DocumentFactory::create('top  secret'));

        self::assertSame(['Document content contains prohibited words: "top secret".'], $result->errors());
    }

    public function testInvalidUtf8ContentFailsInsteadOfSilentlyPassing(): void
    {
        $result = new ProhibitedWordsRule('secret')->validate(DocumentFactory::create("secret \xC3\x28"));

        self::assertFalse($result->isValid());
        self::assertStringContainsString('UTF-8', $result->errors()[0]);
    }

    public function testFailedSearchRejectsInsteadOfSilentlyPassing(): void
    {
        // Too long for a regex, so preg_match returns false; @ hides its compile warning.
        $result = @new ProhibitedWordsRule(str_repeat('a', 70_000))->validate(DocumentFactory::create('clean'));

        self::assertFalse($result->isValid());
    }

    public function testRequiresAtLeastOneWord(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProhibitedWordsRule();
    }

    public function testRejectsBlankWord(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProhibitedWordsRule('ok', '  ');
    }

    public function testRejectsWordOfOnlyUnicodeSpaces(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProhibitedWordsRule("\u{00A0}\u{2003}");
    }

    public function testRejectsInvalidUtf8Word(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProhibitedWordsRule("\xC3\x28");
    }
}
