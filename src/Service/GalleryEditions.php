<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Repository\GalleryPrintCopyRepository;

// The numbered edition of a media, shared by its screen and the MCP tools: announced once, its register written then, and frozen afterwards - thirty, and no thirty-first
class GalleryEditions
{
    public function __construct(
        private readonly GalleryPrintCopyRepository $printCopyRepository,
    ) {
    }

    // The size the media now carries settled against the one it carried, false when a change of an edition already announced was put back
    public function settle(GalleryMedia $media, mixed $previous): bool
    {
        // Anything but a positive number is an open edition, both sides normalised so a media carrying a zero compares as open and stays repairable
        $previous = \is_int($previous) && $previous > 0 ? $previous : null;
        $size = $media->getEditionSize();
        $size = null !== $size && $size > 0 ? $size : null;
        $media->setEditionSize($size);

        if ($previous === $size) {
            return true;
        }

        // Nothing announced yet, so this is the announcement: the rows are written now, claiming from them being what selling a numbered print means (see GalleryPrintCopyRepository::claimNumber)
        if (null === $previous) {
            $this->printCopyRepository->openEdition($media, $size);

            return true;
        }

        $media->setEditionSize($previous);

        return false;
    }
}
