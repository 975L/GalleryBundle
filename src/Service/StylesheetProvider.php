<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use c975L\UiBundle\Contract\BundleStylesheetManagementProviderInterface;
use c975L\UiBundle\Contract\BundleStylesheetProviderInterface;

class StylesheetProvider implements BundleStylesheetProviderInterface, BundleStylesheetManagementProviderInterface
{
    public function getStylesheets(): array
    {
        return [
            'bundles/c975lgallery/css/styles.min.css',
        ];
        // Gallery shape tokens ship commented out in the app's gallery.css, colors and fonts staying admin-editable
    }

    // Block kind silhouettes for the back-office picker, also usable on a public showcase through its stylesheet provider
    public function getManagementStylesheets(): array
    {
        return [
            'bundles/c975lgallery/css/block-thumbs.min.css',
        ];
    }
}
