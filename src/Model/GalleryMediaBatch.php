<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Model;

// Shared batch upload settings object for both upload screens, so a setting added here reaches both
final class GalleryMediaBatch
{
    public function __construct(
        // Title seed for every batch media numbered from the category's end, else each falls back to its filename
        public readonly ?string $titleRoot = null,
        public readonly ?string $credits = null,
        public readonly bool $rightsReserved = false,
        // Keeps the untouched upload alongside the derivatives, under GalleryMedia::ORIGINAL_DIRECTORY - see UiBundle's VichOriginalKeepableInterface
        public readonly bool $keepOriginals = false,
        // Stamps the signature in a corner of every derivative, light or dark per photo; a null corner takes the site-wide one
        public readonly bool $watermark = false,
        public readonly ?string $watermarkPosition = null,
    ) {
    }
}
