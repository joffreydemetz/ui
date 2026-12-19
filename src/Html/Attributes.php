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
     * Parse an attribute string into key/value pairs. Only `name="value"` pairs are
     * read: single-quoted, unquoted and bare (boolean) attributes are left out.
     *
     * @return array<string, string>
     */
    public static function parse(string $string): array
    {
        $attr = [];
        $list = [];

        preg_match_all('/([\w:-]+)[\s]?=[\s]?"([^"]*)"/i', $string, $attr);

        if (is_array($attr)) {
            $numPairs = count($attr[1]);
            for ($i = 0; $i < $numPairs; $i++) {
                $list[$attr[1][$i]] = $attr[2][$i];
            }
        }

        return $list;
    }

    /**
     * Merge key/value pairs back into an attribute string. Returns the string
     * with a leading space (or '' when empty), ready to drop after a tag name.
     * Values are HTML-escaped (existing entities kept); a key that is not a
     * valid attribute name is dropped. `true` / `false` render as "true" / "false",
     * null and '' as an empty value, 0 and '0' as "0"; a `class` array is
     * de-duplicated and joined.
     *
     * @param array<int|string, mixed> $attrs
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

            if ($key === 'class' && is_array($value)) {
                $value = array_unique($value);
                $value = implode(' ', $value);
                if (empty($value)) {
                    continue;
                }
            }

            if (true === $value) {
                $value = 'true';
            } elseif (false === $value) {
                $value = 'false';
            } elseif (null !== $value && '' !== $value) {
                // HTML-escaped; an entity already in the value (parse() hands
                // them over as written) is kept as it is
                $value = htmlspecialchars(trim((string) $value), ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8', false);
            } else {
                $value = '';
            }

            $attributes[] = $key . '="' . $value . '"';
        }

        $attrs = implode(' ', $attributes);
        if ($attrs !== '') {
            return ' ' . $attrs;
        }

        return '';
    }
}
