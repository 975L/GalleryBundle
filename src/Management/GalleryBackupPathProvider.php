<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Management;

use c975L\ConfigBundle\Management\BackupPath;
use c975L\ConfigBundle\Management\BackupPathProviderInterface;
use c975L\GalleryBundle\Entity\GalleryMedia;

// Declares the gallery upload folders for backup, the only content git and a database dump cannot restore
class GalleryBackupPathProvider implements BackupPathProviderInterface
{
    // Category folder and file name follow GalleryMedia::getVichMediaPath, so two roots cover medium, siblings, videos and originals
    public function getBackupPaths(): array
    {
        return [
            // Mirrored rather than archived: a gallery grows without bound, bzip2 gains about nothing on a webp, and a photo needs a copy rather than a history
            new BackupPath('public/' . GalleryMedia::MEDIA_DIRECTORY, BackupPath::MODE_MIRROR),
            // The untouched uploads kept outside the document root, which is what lets a media be re-processed later without a re-upload
            new BackupPath(GalleryMedia::ORIGINAL_DIRECTORY . '/' . GalleryMedia::MEDIA_DIRECTORY, BackupPath::MODE_MIRROR),
        ];
    }
}
