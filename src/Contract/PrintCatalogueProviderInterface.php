<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Contract;

use c975L\GalleryBundle\Model\PrintCatalogueEntry;

// Optional catalogue a lab proposes as a starting point (sizes, papers, references), its prices being placeholders and every line imported unpublished
interface PrintCatalogueProviderInterface
{
    // The driver this catalogue belongs to, matching PrintFulfilmentInterface::getName() - the importer offers the catalogue of the lab the site actually prints at and no other
    public function getName(): string;

    // The catalogue in reading order, a paper's description being a gallery domain translation id or a plain sentence written as is
    /** @return list<PrintCatalogueEntry> */
    public function getEntries(): array;

    // Given references the lab does not know: an empty list means all checked out, null means nothing could be checked (no API key, lab unreachable)
    /**
     * @param list<string> $skus
     *
     * @return list<string>|null
     */
    public function findUnknownSkus(array $skus): ?array;
}
