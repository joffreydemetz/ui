# Changelog

All notable changes to `jdz/ui`. Versions follow [semver](https://semver.org/): a major drops a PHP
version or breaks an API, a minor adds or deprecates, a patch fixes.

## 1.3.1 — 2026-12-27

### Security

- `Sanitizer::clean()` let an attribute through when it was written inside the `alt` of an image, as
  in `alt="x onerror=&quot;…&quot;"`: with libxml before 2.14 it came out as a real `onerror`. Same
  cause as the fix below. 1.1.0 to 1.3.0 are affected; 2.0.0 is not.

### Fixed

- `Sanitizer::clean()` no longer empties the `alt` of an image when it holds a double quote. libxml
  before 2.14 writes such a value in single quotes, which `Attributes::parse()` did not read.
- `Attributes::parse()` reads `name='value'`, and no longer reads a pair written inside a
  single-quoted value.

## 1.3.0 — 2026-12-19

Compatibility release: PHP >= 8.2 kept, tested on PHP 8.2 to 8.6 with zero deprecations.

### PHP 8.6

- `Helper::clean()` uses `preg_replace()` with the `u` flag instead of `mb_ereg_replace()`, deprecated
  in 8.6. The output is the same: Unicode spaces (U+00A0, U+202F, U+2009…) still fold into one space,
  pinned by a test.
- `Image::render()`: a NUL byte in the source made `is_file()` a `ValueError` on 8.6. Such a path, and
  one with a `..` segment, is no longer looked up on disk: it renders as a missing source.

### Fixed

- `Helper::clean()` turns apostrophes into `’` in the text only. It rewrote attribute values too: an
  `href` with an apostrophe changed, a single-quoted attribute broke.
- `Helper::clean()` and `cleanDom()` turn a byte that is not UTF-8 into `?`; it was a `TypeError`.
  `Sanitizer` does the same first, so every libxml build gives the same result (`café`, `caf�` or
  `caf?` before, depending on the build).
- `Helper::clean()` recomposes `É`, `é`, `À` typed as a letter plus a combining accent, as three lines
  always meant to (an editor had made them no-ops).
- `Attributes::merge()` keeps `0` and `'0'` (they were rendered empty: `alt="0"`, `width="0"`).
- `Sanitizer` drops `\\host` and `/\host` links, which browsers read as the protocol-relative `//host`
  the whitelist already refuses. The `jizy-editor` mirror has to follow.
- `Sanitizer` parses without `LIBXML_PARSEHUGE`: a rich-text field does not need libxml's size limits
  lifted.
- `Image`: a thumbnail older than its source is remade (a replaced picture kept its old thumbnail for
  ever with `cacheLife` 0); a thumbs folder that cannot be made serves the original instead of a PHP
  warning on every render; a thumbnail is written aside and renamed, so a concurrent request never
  serves half a file.

### Deprecated

- `Helper::cleanDom()`: no package or site calls it, and its empty-node rule also removes `<br>` and
  `<img>`. Removed in 2.0.0.

### Documented

- Docblocks on `Helper::clean()`, `cleanDom()`, `Image`'s constructor and `render()`, `Attributes`.
- README: the requirements (`ext-dom`, `ext-libxml`, `ext-mbstring`, now in `composer.json`), what
  `Helper::clean()` does and where (typography over attribute values, `<pre>` folded, double-quoted
  attributes only on `<img>`), the thumbnail rules, no EXIF orientation.

### Tests

- `failOnDeprecation` in `phpunit.xml`; the tests no longer call `imagedestroy()` (deprecated in 8.5).

## 1.2.4 — 2026-12-18

- `Attributes::merge()` HTML-escapes values (existing entities kept) and drops a key that is not an
  attribute name.

## 1.2.3 — 2026-10-31

- `data-zoom` is root-absolute, like `src` and `data-src`.

## 1.2.2 — 2026-10-10

- `Helper::clean()` drops the empty paragraphs after content (a stray quote in the pattern).

## 1.2.1 — 2026-10-04

- `ext-gd` suggested; without it the thumbnails are skipped and the original is served.

## 1.2.0 — 2026-08-29

- `Image`: `width` / `height` of the file actually served.

## 1.1.0 — 2026-08-23

- `Html\Sanitizer`, the server half of the `jizy-editor` whitelist; `Helper` keeps `<s>`.

## 1.0.0 – 1.0.1 — 2026-08-19

- First releases; `Helper` adds a missing `alt` (it blanked existing ones).
