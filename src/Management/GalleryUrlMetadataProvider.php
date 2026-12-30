<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Management;

use c975L\ConfigBundle\Management\UrlMetadataProviderInterface;
use c975L\GalleryBundle\Routing\GalleryRoutePrefix;

// Lists only the gallery index in url-metadata sync, categories and medias describing themselves from their columns
class GalleryUrlMetadataProvider implements UrlMetadataProviderInterface
{
    public function __construct(
        // The same service the routes match on, so a site renaming its prefix from the dashboard - "photos", "galerie" - gets that url declared and not the default one
        private readonly GalleryRoutePrefix $routePrefix,
    ) {
    }

    // The prefix is read at sync time, so a renamed one adds the new url and reports the old one as orphaned
    public function getUrlMetadataPaths(): array
    {
        return ['/' . $this->routePrefix->get()];
    }
}
