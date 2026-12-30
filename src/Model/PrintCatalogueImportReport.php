<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Model;

// Result of one importer run, unchecked (no API key) being reported distinctly from no unknown references
readonly class PrintCatalogueImportReport
{
    /** @param list<string> $unknownSkus */
    public function __construct(
        public int $imported,
        public int $alreadyPresent,
        public array $unknownSkus,
        public bool $unchecked,
        // Rows already there whose shipped sentence or resolution was brought up to date - counted apart from the imports, an admin reading "nothing to import" while forty rows changed being told a lie
        public int $refreshed = 0,
    ) {
    }
}
