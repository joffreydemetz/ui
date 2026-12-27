<?php

declare(strict_types=1);

namespace JDZ\Ui\Tests\Html;

use JDZ\Ui\Html\Helper;
use PHPUnit\Framework\TestCase;

/**
 * Concrete subclass exercising the two framework hooks.
 */
class HookedHelper extends Helper
{
    protected static function cleanBlocks(string $html): string
    {
        return str_replace('<div class="jcontainer">', '<div>', $html);
    }

    protected static function cleanLinks(string $html): string
    {
        return str_replace('data-contact="dpo"', 'href="/contact/"', $html);
    }
}

class HelperTest extends TestCase
{
    public function testEmptyishContentCollapsesToEmptyString(): void
    {
        $this->assertSame('', Helper::clean(''));
        $this->assertSame('', Helper::clean('<p> </p>'));
        $this->assertSame('', Helper::clean('<p><br/></p>'));
    }

    public function testFrenchTypographyGetsNonBreakingSpaces(): void
    {
        $this->assertSame(
            'Bonjour&nbsp;: le «&nbsp;monde&nbsp;»&nbsp;!',
            Helper::clean('Bonjour : le « monde » !')
        );
    }

    public function testDisallowedTagsAreStripped(): void
    {
        $cleaned = Helper::clean('<p>ok</p><script>alert("x")</script>');

        $this->assertStringNotContainsString('<script', $cleaned);
        $this->assertStringContainsString('<p>ok</p>', $cleaned);
    }

    public function testStraightApostropheBecomesTypographic(): void
    {
        $this->assertSame('<p>l’été</p>', Helper::clean("<p>l'été</p>"));
    }

    public function testImgWithoutAltGetsEmptyAlt(): void
    {
        $this->assertStringContainsString('alt=""', Helper::clean('<p><img src="a.jpg"></p>'));
    }

    public function testImgKeepsExistingAlt(): void
    {
        $this->assertStringContainsString('alt="Photo"', Helper::clean('<p><img src="a.jpg" alt="Photo"></p>'));
    }

    public function testSubclassHooksRun(): void
    {
        $this->assertStringContainsString(
            '<div><p>x</p></div>',
            HookedHelper::clean('<div class="jcontainer"><p>x</p></div>')
        );
        $this->assertStringContainsString(
            'href="/contact/"',
            HookedHelper::clean('<p><a data-contact="dpo">contact</a></p>')
        );
    }

    public function testCleanDomStripsInlineStylesAndEmptyNodes(): void
    {
        $html = '<p style="color:red">ok</p><p></p>';

        $cleaned = Helper::cleanDom($html);

        $this->assertStringNotContainsString('style=', $cleaned);
        $this->assertStringContainsString('ok', $cleaned);
        $this->assertStringNotContainsString('<p></p>', $cleaned);
    }

    /**
     * An empty paragraph after content is dropped: the pattern had a stray quote
     * and only matched `<p></p>"`.
     */
    public function testCleanDropsEmptyParagraphsAfterContent(): void
    {
        $this->assertSame('<p>Hello</p><p>World</p>', Helper::clean('<p>Hello</p><p> </p><p>World</p><p></p>'));
        $this->assertSame('<p>Hello</p>', Helper::clean('<p>Hello<br /> </p>'));
    }

    /**
     * Pins the whitespace folding of 1.2 (mb_ereg_replace, deprecated on PHP 8.6): the
     * Unicode spaces (U+00A0, U+202F, U+2009) fold like an ASCII one, then the French
     * typography puts its own &nbsp; back.
     */
    public function testUnicodeSpacesFoldAsBefore(): void
    {
        $this->assertSame('<p>a b&nbsp;: c</p>', Helper::clean("<p>a\u{00A0}\u{00A0}b\u{00A0}: c</p>"));
        $this->assertSame('<p>a b c</p>', Helper::clean("<p>a\u{202F}b\u{2009}c</p>"));
        $this->assertSame('<p>x</p>', Helper::clean("<p>x<br />\u{202F}</p><p>\u{00A0}</p>"));
    }

    /**
     * Before 1.3.0 a byte that is not UTF-8 made clean() a TypeError.
     */
    public function testInvalidUtf8IsScrubbedInsteadOfATypeError(): void
    {
        $this->assertSame('<p>caf? au lait</p>', Helper::clean("<p>caf\xe9 au lait</p>"));
    }

    /**
     * Before 1.3.0 every apostrophe became ’, attribute values included: a URL changed,
     * a single-quoted attribute broke.
     */
    public function testApostrophesBecomeTypographicInTheTextOnly(): void
    {
        $this->assertSame(
            "<p><a href='/x' title=\"l'ami\">l’ami</a> d’où</p>",
            Helper::clean("<p><a href='/x' title=\"l'ami\">l'ami</a> d’où</p>")
        );
        $this->assertSame('<p title="l’a">x</p>', Helper::clean('<p title="l’a">x</p>'));
    }

    /**
     * Three lines were meant to recompose accents typed as a letter plus a combining mark
     * (text pasted from macOS); an editor had normalised them into no-ops.
     */
    public function testDecomposedAccentsAreRecomposed(): void
    {
        $this->assertSame('<p>Été À</p>', Helper::clean("<p>E\u{0301}te\u{0301} A\u{0300}</p>"));
    }

    public function testAZeroAttributeOfAnImageIsKept(): void
    {
        $this->assertSame('<p><img src="a.jpg" alt="0" width="0"></p>', Helper::clean('<p><img src="a.jpg" alt="0" width="0"></p>'));
    }

    public function testCleanDomTakesInvalidUtf8(): void
    {
        $this->assertStringContainsString('caf? au lait', Helper::cleanDom("<p>caf\xe9 au lait</p>"));
    }

    public function testCleanKeepsASingleQuotedImageAttribute(): void
    {
        $this->assertSame(
            '<p><img src="a.jpg" alt="Le &quot;Grand&quot; bleu"></p>',
            Helper::clean('<p><img src=\'a.jpg\' alt=\'Le "Grand" bleu\'></p>')
        );
    }
}
