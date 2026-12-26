# jdz/ui

Shared UI display layer for the JDZ packages — the base both
[`jdz/frontui`](https://jdz.joffreydemetz.com/frontui) and
[`jdz/adminui`](https://jdz.joffreydemetz.com/adminui) extend.

No framework, no Twig.

## Requirements

- PHP >= 8.5, tested on 8.5 and 8.6. On PHP 8.2 to 8.4, use the 1.3 line (`composer require jdz/ui:^1.3`).
- Coming from 1.x: see [UPGRADE.md](UPGRADE.md).
- `ext-dom`, `ext-libxml` (the Sanitizer) and `ext-mbstring` (`mb_scrub()`).
- `ext-gd` only for the opt-in thumbnails (without it the original image is served).

## What's inside

| Class | Purpose |
|---|---|
| `JDZ\Ui\Html\Image` | `<img>` builder with on-demand GD thumbnails (width-constrained, cached under `public/thumbs/`), lazy loading, portrait/landscape hint, missing-source fallback, opt-in `data-zoom` |
| `JDZ\Ui\Html\Attributes` | Parse / merge HTML attribute strings (`merge()` HTML-escapes values, keeps existing entities and drops invalid names) |
| `JDZ\Ui\Html\Sanitizer` | Whitelist sanitiser for rich-text admin fields — the server half of the `jizy-editor` pair |
| `JDZ\Ui\Html\Tier` | What such a field may hold: `Tier::Full` or `Tier::Minimal` |
| `JDZ\Ui\Html\Helper` | WYSIWYG content normaliser (French typography, whitespace folding, `alt` on images) — **not** a sanitiser |
| `JDZ\Ui\Html\HelperHooks` | A framework's own markup rules, run by `Helper::clean()` |

## Usage

```php
use JDZ\Ui\Html\Image;

$image = new Image(
    publicPath: __DIR__ . '/public',
    thumbsDir: 'thumbs',
    cacheLife: 0,
    fallbackSrc: '/media/share.png',
);

echo $image->render('media/photos/le-parc.jpg', 'Le parc', width: 120);
// <img src="/thumbs/media_photos_le-parc.jpg-120.jpg" alt="Le parc" width="120" height="80"
//      loading="lazy" data-orientation="landscape" data-src="/media/photos/le-parc.jpg" />
```

`width`/`height` are the intrinsic size of the file in `src` (the thumb here),
so the browser reserves the slot before the lazy load — no layout shift. They
are hints, not sizing: with the `img { height: auto }` reset (jizy-basics ships
it) any CSS `width` keeps the ratio exactly as it would without them.

- `render($src, $alt = '', $zoom = false, $width = 0)`: `$src` is relative to `publicPath`; a path
  with a NUL byte or a `..` segment is not looked up on disk (rendered as a missing source). Double
  quotes are removed from `$alt`.
- Thumbnails are named after the source path (`/` → `_`) and the width. One older than its source
  (a picture replaced under the same name) is remade; `cacheLife` (seconds, 0 = no expiry) only adds
  an age limit. A thumbs folder that cannot be made serves the original.
- No EXIF orientation: a phone photo stored rotated gets a rotated thumbnail. An animated GIF gets a
  still one.

`data-src` pairs with a lazy loader (jizy-front/lozad swaps the thumb for the
original on scroll); `data-zoom` pairs with a picture viewer; both are inert
without JS. Like `src`, both are root-absolute (`/media/…`), so they resolve on
any page without a `<base href>`.

## The rich-text whitelist

`Sanitizer::clean($html, $tier)` is what a rich-text admin field runs on save.
It applies a tag + attribute whitelist over a parsed DOM, then hands the result
to `Helper::clean()` for the French typography — in that order, because
`Helper::clean()` is `strip_tags`-based and is **not** a sanitiser: run first, it
would leave a `<script>` body behind as visible text.

```php
use JDZ\Ui\Html\Sanitizer;
use JDZ\Ui\Html\Tier;

Sanitizer::clean($posted);                    // whitelist + typography, Tier::Full
Sanitizer::clean($posted, Tier::Minimal);
Sanitizer::whitelist($posted, Tier::Full);    // the whitelist alone
```

| tier | tags kept |
|---|---|
| `Tier::Minimal` | `p br strong em a` |
| `Tier::Full` | + `h2 h3 h4 u s ul ol li blockquote figure figcaption img` |

Attributes: `href` / `title` / `target="_blank"` on `<a>`, `src` / `alt` on
`<img>`, `class="pull-left|pull-right"` on `<figure>`, and an alignment on
`p h2 h3 h4 li` — accepted only as a lone `text-align: center|right|justify`
declaration (a legacy `align="…"` attribute is converted to it, `left` is
dropped, and any other property takes the whole `style` down with it).

### It is half of a pair

The other half is [`jizy-editor`](https://jizy.joffreydemetz.com/editor)'s
`lib/js/Sanitizer.js`, which enforces the same whitelist in the browser on paste.
The two are deliberate mirrors — same tags, same attributes, same renames, same
URL rules — and are checked against one shared corpus. (1.3.0 drops `\\host` and `/\host` links,
which browsers read as `//host`: the editor half has to follow.) A browser-side sanitiser
stops accidents, not attackers, so **the server is the one that decides**: when
they disagree, this class wins.

## The typography (`Helper::clean()`)

`Helper::clean($html)` is the second half of `Sanitizer::clean()`, and can run alone on markup you
trust. It:

- drops a fragment that is only an empty paragraph, and the empty paragraphs and trailing `<br />`
  inside the content;
- folds every run of whitespace, Unicode spaces included, into one space — in `<pre>` too;
- puts `&nbsp;` before `: ; ? !` and inside `« »` — over the whole string, attribute values
  included (`style="margin:0 !important"` becomes `margin:0&nbsp;!important`);
- turns `'` into `’` in the text only (since 1.3.0: before, URLs and single-quoted attributes were
  rewritten too);
- adds `alt=""` to an `<img>` without one;
- turns a byte that is not UTF-8 into `?` (it was a `TypeError`).

A framework strips its editor wrappers and rewrites its links through a `HelperHooks`, whose
`cleanBlocks()` and `cleanLinks()` run among these: `Helper::clean($html, new SiteHooks())`.

`Attributes::merge()` renders `true` as a bare attribute (`controls`) and leaves a `false` one out, except
in `aria-*` and `data-*` (`aria-expanded="false"`); null is an empty value, and a `class` list is
de-duplicated. `Attributes::parse()` reads every quoting; a bare attribute is `''`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md); how to move from 1.x is in [UPGRADE.md](UPGRADE.md).

## Tests

```
composer test
```
