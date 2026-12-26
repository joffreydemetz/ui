<?php

declare(strict_types=1);

namespace JDZ\Ui\Html;

/**
 * HTML content helpers — normalise WYSIWYG content for front display: French
 * typography (non-breaking spaces before `: ; ? !` and inside guillemets,
 * typographic apostrophes), whitespace folding, `alt` on images, and a framework's own
 * rules through HelperHooks.
 *
 * Not a sanitiser: its `strip_tags()` list keeps iframe, object, embed and svg, and
 * every attribute. Sanitizer::clean() runs the whitelist first, then this.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final class Helper
{
    /**
     * Normalises an HTML fragment: empty paragraphs dropped, whitespace folded (Unicode
     * spaces included, `<pre>` too), French typography, `’` for the apostrophes of the
     * text (attribute values are left as they are), `alt=""` on images without one.
     * Bytes that are not UTF-8 become `?`. The typography and the folding apply to the
     * whole string, attribute values included.
     *
     * @param HelperHooks|null $hooks a framework's own markup rules, run among these
     */
    public static function clean(string $html, ?HelperHooks $hooks = null): string
    {
        if ('' === $html) {
            return '';
        }

        // a byte that is not UTF-8 made the /u patterns below return null
        $html = mb_scrub($html, 'UTF-8');

        if (preg_match("/^<p>\s*<\/p>$/", $html)) {
            return '';
        }

        if (preg_match("/^<p>\s*<br([\s\/])?>\s*<\/p>$/", $html)) {
            return '';
        }

        // accents typed as a letter + a combining mark (text pasted from macOS)
        $html = str_replace(["E\u{0301}", "e\u{0301}", "A\u{0300}"], ['É', 'é', 'À'], $html);
        $html = str_replace('&nbsp;', ' ', $html);

        $html = strip_tags($html, '<code><span><div><label><a><br><p><b><i><del><strike><s><u><img><video><audio><iframe><object><embed><param><blockquote><mark><cite><small><ul><ol><li><hr><dl><dt><dd><sup><sub><big><pre><code><figure><figcaption><strong><em><table><tr><td><th><tbody><thead><tfoot><h1><h2><h3><h4><h5><h6><footer><header><svg><g><image>');

        $html = self::inText($html, fn(string $text) => str_replace("’", "'", $text));

        // /u: \s also matches U+00A0, U+202F, U+2009, as mb_ereg_replace() did
        $html = preg_replace('/\s+/u', ' ', $html) ?? $html;
        $html = str_replace('« ', '«&nbsp;', $html);
        $html = str_replace(' »', '&nbsp;»', $html);
        $html = str_replace(' :', '&nbsp;:', $html);
        $html = str_replace(' ;', '&nbsp;;', $html);
        $html = str_replace(' ?', '&nbsp;?', $html);
        $html = str_replace(' !', '&nbsp;!', $html);

        $html = $hooks?->cleanBlocks($html) ?? $html;

        // alt attribute on img tags if not set for SEO purposes
        $html = preg_replace_callback('/<img ([^>]+)>/', function (array $m): string {
            $attrs = Attributes::parse($m[1]);

            if (!isset($attrs['alt'])) {
                $attrs['alt'] = '';
            }

            return '<img' . Attributes::merge($attrs) . '>';
        }, $html) ?? $html;

        $html = $hooks?->cleanLinks($html) ?? $html;

        $html = self::inText($html, fn(string $text) => str_replace("'", "’", $text));

        $html = preg_replace('~<br />\s*</p>~u', '</p>', $html) ?? $html;
        $html = preg_replace('~<p>\s*</p>~u', '', $html) ?? $html;

        return $html;
    }

    /**
     * Applies $fn to the text between the tags, never to a tag or its attributes.
     *
     * @param callable(string): string $fn
     */
    private static function inText(string $html, callable $fn): string
    {
        $parts = preg_split('/(<[^>]*>)/', $html, -1, \PREG_SPLIT_DELIM_CAPTURE);
        if (false === $parts) {
            return $html;
        }

        // even indexes are text, odd ones the captured tags
        foreach ($parts as $i => $part) {
            if (0 === $i % 2) {
                $parts[$i] = $fn($part);
            }
        }

        return implode('', $parts);
    }
}
