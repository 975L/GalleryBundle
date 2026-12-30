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
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

// Zips highres or kept originals of selected medias, the only way to get files back without ssh
class GalleryMediaArchiver
{
    // What the two buttons of the medias toolbar ask for (see gallery_category_edit.html.twig)
    public const string VARIANT_HIGHRES = 'highres';
    public const string VARIANT_ORIGINAL = 'original';

    public const array VARIANTS = [self::VARIANT_HIGHRES, self::VARIANT_ORIGINAL];

    // Limit beyond which an archive is refused before writing, as it is built in the temporary directory; 100 phone originals weigh about 500 MB
    public const int MAX_TOTAL_BYTES = 1073741824;

    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // Zip of the selection, null if it holds no file, so a message is shown rather than an empty download
    /**
     * @param iterable<GalleryMedia> $medias
     *
     * @throws \RuntimeException when the archive cannot be written, which the caller tells apart from the empty selection above
     */
    public function archive(iterable $medias, string $variant, string $name): ?BinaryFileResponse
    {
        $files = $this->files($medias, $variant);
        if ([] === $files) {
            return null;
        }

        // Written into the tempnam() file itself, as a second .zip path would not be removed by deleteFileAfterSend()
        $archivePath = tempnam(sys_get_temp_dir(), 'gallery_medias_');
        if (false === $archivePath) {
            throw new \RuntimeException('The temporary directory refused a file for the archive.');
        }

        $zip = new \ZipArchive();
        if (true !== $zip->open($archivePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE)) {
            @unlink($archivePath);

            throw new \RuntimeException(sprintf('The archive could not be opened for writing at "%s".', $archivePath));
        }

        foreach ($files as $entryName => $diskPath) {
            $zip->addFile($diskPath, $entryName);

            // Stored not deflated: webp and jpeg are already compressed, and deflating large originals would cause timeouts
            $zip->setCompressionName($entryName, \ZipArchive::CM_STORE);
        }

        // Refused rather than truncated, here too: a disk that filled up mid archive is said so, never passed off as a zip an admin would find short of half its photographs
        if (!$zip->close()) {
            @unlink($archivePath);

            throw new \RuntimeException(sprintf('The archive could not be written at "%s".', $archivePath));
        }

        $response = new BinaryFileResponse($archivePath, 200, ['Content-Type' => 'application/zip']);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, sprintf('%s-%s_%s.zip', $name, $variant, date('Ymd_His')));
        $response->deleteFileAfterSend(true);

        return $response;
    }

    // What the selection weighs, before anything is written - the caller compares it to MAX_TOTAL_BYTES and says so rather than starting an archive it would have to abandon
    /** @param iterable<GalleryMedia> $medias */
    public function weigh(iterable $medias, string $variant): int
    {
        $total = 0;
        foreach ($this->files($medias, $variant) as $diskPath) {
            $total += (int) filesize($diskPath);
        }

        return $total;
    }

    // Existing files of the selection keyed by archive name, missing ones contributing nothing
    /**
     * @param iterable<GalleryMedia> $medias
     *
     * @return array<string, string> archive entry name => absolute path
     */
    private function files(iterable $medias, string $variant): array
    {
        $files = [];
        foreach ($medias as $media) {
            $diskPath = $this->diskPath($media, $variant);
            if (null === $diskPath || !is_file($diskPath)) {
                continue;
            }

            $files[$this->entryName($media, $diskPath, $files)] = $diskPath;
        }

        return $files;
    }

    // The highres file sits beside the stored one, the original outside public/ (see GalleryMedia::ORIGINAL_DIRECTORY)
    private function diskPath(GalleryMedia $media, string $variant): ?string
    {
        if (self::VARIANT_ORIGINAL === $variant) {
            $filename = $media->getOriginalFilename();

            return null === $filename ? null : $this->projectDir . '/' . GalleryMedia::ORIGINAL_DIRECTORY . '/' . $filename;
        }

        $filename = $media->getHighresFilename();

        return null === $filename ? null : $this->projectDir . '/public/' . $filename;
    }

    // Named by the media slug rather than the uniqid stored name, keeping the file's own extension
    /** @param array<string, string> $taken */
    private function entryName(GalleryMedia $media, string $diskPath, array $taken): string
    {
        $extension = pathinfo($diskPath, \PATHINFO_EXTENSION);
        $base = (string) ($media->getSlug() ?? pathinfo($diskPath, \PATHINFO_FILENAME));
        $base = '' === $base ? 'media' : $base;

        // A slug is unique within its category and a selection never spans two, so this only ever answers for a gallery stored before slugs existed - two such medias would otherwise silently become one entry
        $name = $base . '.' . $extension;
        $suffix = 1;
        while (isset($taken[$name])) {
            $name = $base . '-' . ++$suffix . '.' . $extension;
        }

        return $name;
    }
}
