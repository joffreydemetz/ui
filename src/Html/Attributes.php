<?php

declare(strict_types=1);

namespace JDZ\Ui\Html;

/**
 * Parse / merge HTML tag attributes.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Attributes
{
    /**
     * Parse an attribute string into key/value pairs, whatever the quotes: `a="1"`, `a='1'`,
     * `a=1`. A bare attribute (`controls`) has the value '', as in HTML.
     *
     * @return array<string, string>
     */
    public static function parse(string $string): array
    {
        preg_match_all(
            '~([^\s"\'<>/=]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?~',
            $string,
            $matches,
            \PREG_SET_ORDER | \PREG_UNMATCHED_AS_NULL,
        );

        $list = [];
        foreach ($matches as $m) {
            $list[(string) $m[1]] = $m[2] ?? $m[3] ?? $m[4] ?? '';
        }

        return $list;
    }

    /**
     * Merge key/value pairs back into an attribute string. Returns the string
     * with a leading space (or '' when empty), ready to drop after a tag name.
     * Values are HTML-escaped (existing entities kept); a key that is not a
     * valid attribute name is dropped. `true` is a bare attribute (`controls`) and
     * `false` leaves it out, except in aria-* and data-*, where the word is the
     * value; null and '' are an empty value; a `class` list is de-duplicated and
     * joined, and left out when empty.
     *
     * @param array<int|string, scalar|list<string>|null> $attrs a list for `class` only
     */
    public static function merge(array $attrs = []): string
    {
        $attributes = [];
        foreach ($attrs as $key => $value) {
            $key = (string) $key;

            // a name that is not an attribute name (a space, a quote, > / =)
            // would write more than one attribute: it is left out
            if (!preg_match('/^[^\s"\'<>\/=&\x00-\x1F\x7F]+$/u', $key)) {
                continue;
            }

            if (is_array($value)) {
                $value = implode(' ', array_unique(array_filter($value, fn(string $class) => '' !== $class)));
                if ('' === $value) {
                    continue;
                }
            }

            if (is_bool($value)) {
                if (preg_match('/^(aria|data)-/i', $key)) {
                    $value = $value ? 'true' : 'false';
                } else {
                    if ($value) {
                        $attributes[] = $key;
                    }
                    continue;
                }
            }

            // HTML-escaped; an entity already in the value (parse() hands
            // them over as written) is kept as it is
            $value = htmlspecialchars(trim((string) $value), ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8', false);

            $attributes[] = $key . '="' . $value . '"';
        }

        return [] === $attributes ? '' : ' ' . implode(' ', $attributes);
    }
}
