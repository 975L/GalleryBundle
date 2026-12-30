<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Contract;

use c975L\GalleryBundle\Entity\GalleryMedia;

// One kind of automatic gallery, only providing the list; implement and tag this to add a gallery to the index, menus and sitemap
interface AutomaticGalleryInterface
{
    // The kind this gallery answers to, stored on the category it owns (see GalleryCategory::AUTOMATIC_LATEST)
    public function getKind(): string;

    // Whether this site wants that gallery at all - asked before the category is created, so a feature nobody turned on never leaves a row behind
    public function isAvailable(): bool;

    /** @return list<GalleryMedia> */
    public function getMedias(): array;
}
