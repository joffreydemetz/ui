<?php

declare(strict_types=1);

namespace JDZ\Ui\Html;

/**
 * Framework-agnostic <img> tag builder.
 *
 * Default mode: a native lazy-loaded <img> serving the original asset (no GD).
 *
 * Opt-in thumbnail mode: when render() is given a target $width and the source
 * is a resolvable raster larger than that width, an on-demand thumbnail is
 * generated (GD) and cached under <publicPath>/<thumbsDir>/, and the tag is
 * emitted as `src`=thumb + `data-src`=original — the shape the jizy-front bundle's
 * lozad lazy-loader + picviewer (`data-zoom`) expect. width 0 (the default) keeps
 * the original thumbnail-free behavior, so existing callers are unaffected.
 *
 * Optional fallback: when a $fallbackSrc is configured, a missing source renders
 * that placeholder instead of a broken <img>. Empty (the default) = no fallback.
 *
 * Every resolvable image carries `width`/`height` — the intrinsic size of the
 * file actually served (the thumb when there is one) — so the browser reserves
 * the slot before the lazy load instead of shifting the layout. They are hints,
 * not sizing: pair them with an `img { height: auto }` reset (jizy-basics ships
 * it) and a CSS `width` keeps the ratio exactly as it did without them.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Image
{
    private readonly string $publicPath;
    private readonly string $thumbsDir;

    /**
     * @param string $publicPath  the site's public folder; every source is relative to it
     * @param string $thumbsDir   the thumbnails' folder, under $publicPath
     * @param int    $cacheLife   seconds a thumbnail is kept; 0 = until its source changes
     * @param string $fallbackSrc the URL of a placeholder for a missing source; '' = none
     */
    public function __construct(
        string $publicPath,
        string $thumbsDir = 'thumbs',
        private readonly int $cacheLife = 0,
        private readonly string $fallbackSrc = '',
    ) {
        $this->publicPath = rtrim($publicPath, '/\\');
        $this->thumbsDir = trim($thumbsDir, '/\\');
    }

    /**
     * The `<img>` tag of an image. Name the options: `render($src, $alt, zoom: true, width: 800)`.
     *
     * @param string $src   path under the public folder (a leading / is ignored); a path with
     *                      a NUL byte or a `..` segment is not looked up on disk
     * @param string $alt   the alternative text; double quotes are removed
     * @param bool   $zoom  adds data-zoom (the original) for the picture viewer
     * @param int    $width the thumbnail's width; 0 serves the original
     */
    public function render(string $src, string $alt = '', bool $zoom = false, int $width = 0): string
    {
        // a NUL byte made is_file() a ValueError on PHP 8.6; a `..` segment reached
        // images outside the public folder. Neither is read from disk.
        $unsafe = str_contains($src, "\0") || 1 === preg_match('~(^|[/\\\\])\.\.([/\\\\]|$)~', $src);
        $src = ltrim(str_replace("\0", '', $src), '/');
        $full = $unsafe ? '' : $this->publicPath . '/' . $src;

        // Missing source → serve the configured fallback placeholder (if any),
        // skipping thumbnail/orientation/zoom (nothing to size or zoom). Its own
        // dimensions are still emitted when it resolves under the public path.
        if ('' !== $this->fallbackSrc && ('' === $full || !is_file($full))) {
            $attrs = [
                'src' => $this->fallbackSrc,
                'alt' => trim(str_replace('"', '', $alt)),
            ];

            $fallbackFull = $this->publicPath . '/' . ltrim($this->fallbackSrc, '/');
            if (is_file($fallbackFull) && false !== ($size = @getimagesize($fallbackFull))) {
                $attrs['width'] = (string) $size[0];
                $attrs['height'] = (string) $size[1];
            }
            $attrs['loading'] = 'lazy';

            return $this->tag($attrs);
        }

        $attrs = [
            'src' => '/' . $src,
            'alt' => trim(str_replace('"', '', $alt)),
        ];
        $thumb = null;
        $orientation = null;

        if ('' !== $full && is_file($full) && false !== ($size = @getimagesize($full))) {
            [$w, $h, $type] = $size;
            if ($width > 0) {
                $thumb = $this->thumbnail($src, $full, (int) $type, (int) $w, (int) $h, $width);
            }

            // Intrinsic size of the file actually served (thumb or original) —
            // reserves the slot before the lazy load; CSS still owns the box.
            $attrs['width'] = (string) ($thumb['w'] ?? $w);
            $attrs['height'] = (string) ($thumb['h'] ?? $h);
            // Orientation hint the theme uses for portrait/landscape styling.
            $orientation = $w < $h ? 'portrait' : 'landscape';
        }

        $attrs['loading'] = 'lazy';

        if (null !== $orientation) {
            $attrs['data-orientation'] = $orientation;
        }

        if (null !== $thumb) {
            // Thumb is the placeholder; lozad swaps to the original on scroll.
            $attrs['src'] = $thumb['url'];
            $attrs['data-src'] = '/' . $src;
        }

        if ($zoom) {
            $attrs['data-zoom'] = '/' . $src;
        }

        return $this->tag($attrs);
    }

    /**
     * @param array<string, string> $attrs  in emission order
     */
    private function tag(array $attrs): string
    {
        $html = '';
        foreach ($attrs as $key => $value) {
            $html .= ' ' . $key . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
        }

        return '<img' . $html . ' />';
    }

    /**
     * Generate/reuse a width-constrained thumbnail (GD). Returns the root-absolute
     * thumb URL with the thumb's pixel size, or null when not applicable
     * (unsupported type, or the source is already <= the target width — the
     * caller then serves the original).
     *
     * @return array{url: string, w: int, h: int}|null
     */
    private function thumbnail(string $src, string $full, int $type, int $srcW, int $srcH, int $width): ?array
    {
        if (!in_array($type, [\IMAGETYPE_JPEG, \IMAGETYPE_PNG, \IMAGETYPE_GIF], true)) {
            return null;
        }
        if ($srcW <= $width) {
            return null;
        }
        // GD is optional (composer "suggest"): without it the original is served.
        if (!function_exists('imagecreatetruecolor')) {
            return null;
        }

        $targetW = $width;
        $targetH = (int) floor($srcH * ($width / $srcW));
        if ($targetH < 1) {
            return null;
        }

        $thumbsAbs = $this->publicPath . '/' . $this->thumbsDir;
        $name = str_replace(['/', '\\'], '_', $src) . '-' . $width . '.' . pathinfo($src, PATHINFO_EXTENSION);
        $thumbAbs = $thumbsAbs . '/' . $name;
        $result = ['url' => '/' . $this->thumbsDir . '/' . $name, 'w' => $targetW, 'h' => $targetH];

        if (is_file($thumbAbs)) {
            $made = (int) @filemtime($thumbAbs);
            // a thumbnail older than its source (a picture replaced under the same name) is remade
            if ($made >= (int) @filemtime($full) && (0 === $this->cacheLife || (time() - $made) < $this->cacheLife)) {
                return $result;
            }
            @unlink($thumbAbs);
        }

        // a folder that cannot be made: the original is served
        if (!is_dir($thumbsAbs) && !@mkdir($thumbsAbs, 0775, true) && !is_dir($thumbsAbs)) {
            return null;
        }

        $image = match ($type) {
            \IMAGETYPE_JPEG => @imagecreatefromjpeg($full),
            \IMAGETYPE_PNG => @imagecreatefrompng($full),
            \IMAGETYPE_GIF => @imagecreatefromgif($full),
            default => false,
        };
        if (false === $image) {
            return null;
        }

        $thumb = imagecreatetruecolor($targetW, $targetH);
        if (in_array($type, [\IMAGETYPE_PNG, \IMAGETYPE_GIF], true)) {
            imagecolortransparent($thumb, imagecolorallocatealpha($thumb, 255, 255, 255, 127));
            if (\IMAGETYPE_PNG === $type) {
                imagealphablending($thumb, false);
                imagesavealpha($thumb, true);
            }
        }

        imagecopyresampled($thumb, $image, 0, 0, 0, 0, $targetW, $targetH, $srcW, $srcH);

        // written aside, then renamed: a concurrent request never serves half a file
        $tmp = $thumbAbs . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $ok = match ($type) {
            \IMAGETYPE_JPEG => @imagejpeg($thumb, $tmp, 85),
            \IMAGETYPE_PNG => @imagepng($thumb, $tmp, 6),
            \IMAGETYPE_GIF => @imagegif($thumb, $tmp),
            default => false,
        };
        if (!$ok || !@rename($tmp, $thumbAbs)) {
            @unlink($tmp);

            return null;
        }

        return $result;
    }
}
