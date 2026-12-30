<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Contract;

// Fields a site adds to categories and medias, held in "data", implemented by the app and collected through the "gallery.customization_provider" tag
interface GalleryCustomizationProviderInterface
{
    // Form type mapped on GalleryCategory::$data for the site's own gallery fields, null if it adds none
    /** @return class-string|null */
    public function getCategoryDataFormType(): ?string;

    // Same for GalleryMedia::$data, the site's own facts about a photograph, the caption being a column of its own (GalleryMedia::$description)
    /** @return class-string|null */
    public function getMediaDataFormType(): ?string;
}
