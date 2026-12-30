<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Model;

use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Entity\GalleryPrintFormat;

// A photograph at one size, what is bought and held by a basket line, computed from catalogue and printable photos with no table
readonly class PrintOffer
{
    public function __construct(
        public GalleryMedia $media,
        public GalleryPrintFormat $format,
    ) {
    }

    // What PaymentBundle keys this line on, and what findItem() is given back. Two ids and not one because the pair has no id of its own
    public function getId(): string
    {
        return sprintf('%d:%s', (int) $this->media->getId(), (string) $this->format->getSlug());
    }

    // Reads back what getId() wrote, or null when the string is not one it produced.
    /** @return array{0: int, 1: string}|null */
    public static function parseId(int | string $id): ?array
    {
        if (!\is_string($id) || !str_contains($id, ':')) {
            return null;
        }

        [$mediaId, $formatSlug] = explode(':', $id, 2);

        if ('' === $formatSlug || !ctype_digit($mediaId)) {
            return null;
        }

        return [(int) $mediaId, $formatSlug];
    }
}
