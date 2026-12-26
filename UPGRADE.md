# Upgrade guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5** and runs on 8.6. On PHP 8.2 to 8.4, stay on the 1.3 line (`^1.3`): it still
gets fixes. What `Sanitizer` keeps of an HTML fragment does not change.

### Removed

| 1.x | 2.0.0 |
|---|---|
| `Helper::cleanDom()` (deprecated since 1.3.0) | `Sanitizer::clean()` |
| `Sanitizer::FULL`, `Sanitizer::MINIMAL` | `Tier::Full`, `Tier::Minimal` |

### Changed

- **`Sanitizer::clean()` and `whitelist()` take a `Tier`** (`JDZ\Ui\Html\Tier`), not a string. An unknown
  string meant the full set, silently. A site that re-exports the constants keeps its own names:

  ```php
  public const Tier MINIMAL = Tier::Minimal;
  public const Tier FULL = Tier::Full;

  public static function clean(string $html, Tier $tier = self::FULL): string
  ```

  For a value read from a config: `Tier::from('minimal')`.
- **`Helper` is final.** The two hooks a subclass overrode are an object given to `clean()`:

  ```php
  // 1.x
  abstract class HtmlHelper extends Helper
  {
      protected static function cleanBlocks(string $html): string { /* … */ }
      protected static function cleanLinks(string $html): string { /* … */ }
  }
  HtmlHelper::clean($html);

  // 2.0.0
  final class HtmlHooks implements HelperHooks
  {
      public function cleanBlocks(string $html): string { /* … */ }
      public function cleanLinks(string $html): string { /* … */ }
  }
  Helper::clean($html, new HtmlHooks());
  ```

  `Helper::clean($html)` alone is unchanged.
- **`Attributes::merge()`** renders `true` as a bare attribute (`controls`) and leaves a `false` one out,
  instead of `"true"` / `"false"`. In `aria-*` and `data-*` the word is the value and stays.
- **`Attributes::parse()`** reads single-quoted, unquoted and bare attributes too (a bare one is `''`).
  Through `Helper::clean()`, the `<img>` of such markup keeps its attributes.

`Image::render()` keeps its signature (1.3.0 announced another one): name the options,
`render($src, $alt, zoom: true, width: 800)`.

### Also in 2.0.0

- PHPUnit 13 for the package's own tests.
