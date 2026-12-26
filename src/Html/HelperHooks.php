<?php

declare(strict_types=1);

namespace JDZ\Ui\Html;

/**
 * A framework's own markup rules, run by Helper::clean() among its own.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface HelperHooks
{
    /**
     * Block-level cleanup, e.g. strip an editor's wrapper markup. Runs after the
     * typography, before the images are normalised.
     */
    public function cleanBlocks(string $html): string;

    /**
     * Link and data-attribute rewriting, e.g. a CMS's own link attributes. Runs after the
     * images are normalised, before the apostrophes are turned into ’.
     */
    public function cleanLinks(string $html): string;
}
