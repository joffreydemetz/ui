<?php

declare(strict_types=1);

namespace JDZ\Ui\Html;

/**
 * What a rich-text field may hold: the tags Sanitizer keeps.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
enum Tier: string
{
    /** Paragraphs, emphasis and links. */
    case Minimal = 'minimal';

    /** Adds headings, lists, quotes, figures and images. */
    case Full = 'full';
}
