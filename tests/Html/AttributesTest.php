<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\Ui\Tests\Html;

use JDZ\Ui\Html\Attributes;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AttributesTest extends TestCase
{
    public function testParseMergeRoundTrip(): void
    {
        $attrs = Attributes::parse('class="a b" data-x="1"');

        $this->assertSame(['class' => 'a b', 'data-x' => '1'], $attrs);
        // merge() returns a leading space, ready to drop after a tag name.
        $this->assertSame(' class="a b" data-x="1"', Attributes::merge($attrs));
    }

    /**
     * Regression: a quote became \" (which HTML does not read: the attribute
     * ended there), and < > & went out raw.
     */
    public function testMergeEscapesValues(): void
    {
        $this->assertSame(
            ' title="a&quot; onmouseover=&quot;x" data-a="&lt;b&gt;&amp;"',
            Attributes::merge(['title' => 'a" onmouseover="x', 'data-a' => '<b>&']),
        );
    }

    public function testMergeKeepsTheEntitiesParseHandsIt(): void
    {
        $attrs = Attributes::parse('alt="Tom &amp; Jerry &lt;3" title="l\'ami"');

        $this->assertSame(' alt="Tom &amp; Jerry &lt;3" title="l\'ami"', Attributes::merge($attrs));
    }

    public function testMergeDropsAnInvalidAttributeName(): void
    {
        $this->assertSame(
            ' ok="2"',
            Attributes::merge(['x onmouseover' => '1', 'ok' => '2', 'a"b' => '3', 'c>d' => '4', '' => '5']),
        );
    }

    public function testMergeAcceptsAnIntValue(): void
    {
        $this->assertSame(' width="120"', Attributes::merge(['width' => 120]));
    }

    /**
     * Only double-quoted values were read: the other attributes were lost.
     */
    public static function quotings(): array
    {
        return [
            'single quotes' => ["src='a.jpg' alt='say \"hi\"'", ['src' => 'a.jpg', 'alt' => 'say "hi"']],
            'no quotes' => ['width=120 height=80 /', ['width' => '120', 'height' => '80']],
            'a bare attribute' => ['controls src="a.mp4" loop', ['controls' => '', 'src' => 'a.mp4', 'loop' => '']],
            'spaces around the =' => ["a = \"1\" b\n=\n'2'", ['a' => '1', 'b' => '2']],
            'an empty value' => ['alt="" title=\'\'', ['alt' => '', 'title' => '']],
            'a = or a name inside a value' => ['href="/x?a=1&b=2" title="b=c d"', ['href' => '/x?a=1&b=2', 'title' => 'b=c d']],
            'nothing' => ['  /', []],
        ];
    }

    #[DataProvider('quotings')]
    public function testParseReadsEveryQuoting(string $string, array $expected): void
    {
        $this->assertSame($expected, Attributes::parse($string));
    }

    public function testASingleQuotedValueIsMergedSafely(): void
    {
        $this->assertSame(' alt="say &quot;hi&quot;"', Attributes::merge(Attributes::parse("alt='say \"hi\"'")));
    }

    /**
     * A boolean attribute is there or not; it rendered as controls="true" and controls="false",
     * which a browser reads as on both times. In aria-* and data-* the word is the value.
     */
    public function testMergeRendersABooleanAsABareAttribute(): void
    {
        $this->assertSame(
            ' controls src="a.mp4" aria-expanded="false" data-open="true"',
            Attributes::merge(['controls' => true, 'loop' => false, 'src' => 'a.mp4', 'aria-expanded' => false, 'data-open' => true]),
        );
        $this->assertSame('', Attributes::merge(['loop' => false]));
    }

    public function testMergeJoinsAClassList(): void
    {
        $this->assertSame(' class="a b"', Attributes::merge(['class' => ['a', 'b', 'a', '']]));
        $this->assertSame('', Attributes::merge(['class' => []]));
    }

    /**
     * Before 1.3.0 '0' and 0 were falsy and rendered empty.
     */
    public function testMergeKeepsAZero(): void
    {
        $this->assertSame(' alt="0" width="0" title=""', Attributes::merge(['alt' => '0', 'width' => 0, 'title' => null]));
    }
}
