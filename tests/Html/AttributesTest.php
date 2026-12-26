<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Ui\Tests\Html;

use JDZ\Ui\Html\Attributes;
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
     * Before 1.3.0 '0' and 0 were falsy and rendered empty.
     */
    public function testMergeKeepsAZero(): void
    {
        $this->assertSame(' alt="0" width="0" title=""', Attributes::merge(['alt' => '0', 'width' => 0, 'title' => null]));
    }
}
