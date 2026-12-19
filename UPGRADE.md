# Upgrade guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5** and runs on 8.6. Everything below is announced in 1.3.0, so a 1.3 install
shows you what to change before you move.

### Removed

| 1.x | 2.0.0 |
|---|---|
| `Helper::cleanDom()` (deprecated since 1.3.0) | `Sanitizer::clean()` |

### Changed

- **`Attributes::merge()`** renders a boolean as a bare attribute (`controls`, or nothing for
  `false`) instead of `"true"` / `"false"`, and takes `array<string, scalar|list<string>|null>`.
  `Attributes::parse()` reads single-quoted, unquoted and bare attributes too. Through
  `Helper::clean()`, the `<img>` of markup that was not double-quoted keeps those attributes.
  Subclasses: `JDZ\FrontUi\Html\Attributes`.
- **`Sanitizer`'s tier** is a backed enum (`Tier::Full`, `Tier::Minimal`); the string constants
  go. An unknown tier no longer means `FULL` silently. The saturn sites that re-export
  `Sanitizer::FULL` / `MINIMAL` in `src/Support/Admin/Html.php` change with it.
- **`Helper`** stops being a class of static methods extended through `static::` hooks: the two
  hooks (`cleanBlocks()`, `cleanLinks()`) become an injected collaborator. Subclasses:
  `JDZ\FrontUi\Html\Helper`, jizy-framework's `Utils\Html\HtmlHelper`.
- **`Image::render()`** takes its options as named arguments or an options object instead of the
  positional `bool $zoom`; the constructor's properties are promoted `readonly`. Subclasses:
  `JDZ\AdminUi\Html\Image`, `JDZ\FrontUi\Html\Image`.

### Also in 2.0.0

- Full parameter and return types (`strict_types` is already on).
- PHPUnit 13 for the package's own tests.
