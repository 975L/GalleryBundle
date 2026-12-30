<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Model\GalleryMediaBatch;
use Symfony\Component\HttpFoundation\File\UploadedFile;

// Turns a batch of uploads into category medias, for the upload screen and the category creation form
class GalleryMediaFactory
{
    public function __construct(
        private readonly GalleryMediaSlugger $mediaSlugger,
    ) {
    }

    /**
     * @param iterable<mixed> $files
     *
     * @return GalleryMedia[]
     */
    public function createFromUploads(GalleryCategory $category, iterable $files, ?GalleryMediaBatch $batch = null): array
    {
        $batch ??= new GalleryMediaBatch();
        $position = $category->getNextMediaPosition();
        $medias = [];

        foreach ($files as $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }

            $index = $position++;

            $media = new GalleryMedia();
            $media->setFile($file);
            $media
                ->setTitle($this->title($batch, $file, $index))
                ->setCredits('' === (string) $batch->credits ? null : $batch->credits)
                ->setRightsReserved($batch->rightsReserved)
                ->setKeepOriginal($batch->keepOriginals)
                ->setWatermark($batch->watermark)
                ->setWatermarkPosition($batch->watermarkPosition)
                ->setPosition($index)
            ;

            // Both ends of the association: a category created with its medias carries them into the cascade that saves them along with it (see GalleryCategory::$medias)
            $category->addMedia($media);

            // Slug is set after the media joins its category, to be unique within it, and before the flush naming the file after it
            $this->mediaSlugger->assign($media, $this->slugBase($batch, $file, $index));

            $medias[] = $media;
        }

        return $medias;
    }

    // A batch shares credits and title root, numbered per media, or falls back to each filename without one
    private function title(GalleryMediaBatch $batch, UploadedFile $file, int $index): string
    {
        $root = trim((string) $batch->titleRoot);

        // Numbered from where the category leaves off rather than from 1, so a second batch continues the series instead of restarting it against the titles the first one left
        return '' !== $root ? $root . ' ' . ($index + 1) : $this->titleFromFilename($file->getClientOriginalName());
    }

    // Slug seed when the title must not be used, as numbered roots would imply an order; null falls back to the title
    private function slugBase(GalleryMediaBatch $batch, UploadedFile $file, int $index): ?string
    {
        $root = trim((string) $batch->titleRoot);

        return '' !== $root ? $root . '-' . $this->captureHash($file, $index) : null;
    }

    // Six hex chars of a hash of the capture date: stable across reorder and retitle, safe against client filenames, date not exposed
    private function captureHash(UploadedFile $file, int $index): string
    {
        $seed = $this->captureDate($file) ?? $file->getClientOriginalName() . '-' . $index;

        return substr(sha1($seed), 0, 6);
    }

    // Read off the temporary upload, the only moment it is there to read: the stored file is a webp conversion (see UiBundle's VichImageResizeListener) and carries no EXIF at all
    private function captureDate(UploadedFile $file): ?string
    {
        // ext-exif is a suggestion, not a requirement - without it every media simply falls back to the seed above
        if (!\function_exists('exif_read_data')) {
            return null;
        }

        // Error suppressed since exif_read_data() warns on files without or with truncated EXIF, both meaning no date
        $exif = @exif_read_data($file->getPathname());
        if (!\is_array($exif)) {
            return null;
        }

        $date = $exif['DateTimeOriginal'] ?? $exif['DateTimeDigitized'] ?? null;

        return \is_string($date) && '' !== $date ? $date : null;
    }

    // Falls back to the original filename when no title root was given - a camera names them IMG_1234, but that at least tells two medias apart until they are retouched
    private function titleFromFilename(string $filename): string
    {
        return ucwords(str_replace(['_', '-'], ' ', pathinfo($filename, \PATHINFO_FILENAME)));
    }
}
