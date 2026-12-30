<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Management;

use c975L\ConfigBundle\Management\ExportProviderInterface;
use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Repository\GalleryCategoryRepository;
use c975L\UiBundle\Management\BlockDataExporter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Serializes categories with medias and files for export, shared by exportSelection() and exportAll()
class GalleryExportProvider implements ExportProviderInterface
{
    public function __construct(
        private readonly GalleryCategoryRepository $galleryCategoryRepository,
        private readonly BlockDataExporter $blockDataExporter,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    public function getKind(): string
    {
        return GalleryImportProvider::KIND;
    }

    public function exportAll(): array
    {
        return $this->serialize($this->galleryCategoryRepository->findAll());
    }

    // @param iterable<GalleryCategory> $categories
    public function serialize(iterable $categories): array
    {
        $files = [];
        $items = [];
        foreach ($categories as $category) {
            $items[] = $this->exportCategoryData($category, $files);
        }

        return ['items' => $items, 'files' => $files];
    }

    // coverMediaIndex is built from the exported medias, since unreadable files are dropped and the index must match the import array
    private function exportCategoryData(GalleryCategory $category, array &$files): array
    {
        $coverMedia = $category->getCoverMedia();

        $exportedMedias = [];
        $coverMediaIndex = null;
        foreach ($category->getMedias() as $media) {
            $data = $this->exportMediaData($media, $files);
            if (null === $data) {
                continue;
            }
            if ($media === $coverMedia) {
                $coverMediaIndex = \count($exportedMedias);
            }
            $exportedMedias[] = $data;
        }

        return [
            'slug' => $category->getSlug(),
            'title' => $category->getTitle(),
            'summarySocialNetwork' => $category->getSummarySocialNetwork(),
            // Same as a media's below: what the site adds to a gallery of its own travels with it
            'data' => $category->getData(),
            'uncategorized' => $category->isUncategorized(),
            // The gallery of the last additions carries its flag too, so a site restoring its content gets it back rather than an empty category nobody remembers what it was for
            'automaticKind' => $category->getAutomaticKind(),
            // A faithful copy: a category exported from the trash is imported into the trash, a sync mirroring the source
            'isDeleted' => $category->isDeleted(),
            // Same for a masked gallery, exactly as a media's own flag travels below: a gallery an admin took off the site comes back off it
            'hidden' => $category->isHidden(),
            'license' => $category->getLicense(),
            'coverMediaIndex' => $coverMediaIndex,
            // The category's editorial lead-in, carried the same way PageExportProvider carries a Page's, its own medias joining the archive
            'blocks' => $this->blockDataExporter->exportBlocks($category->getBlocks(), $files),
            'medias' => $exportedMedias,
        ];
    }

    // Registers the media's files for the zip and returns metadata with references; null if the stored file is unreadable
    private function exportMediaData(GalleryMedia $media, array &$files): ?array
    {
        $storedFile = $this->registerFile($media->getFilename(), 'public', $files);
        if (null === $storedFile) {
            return null;
        }

        // Resolved before the entry is built: the name only travels alongside the bytes it names, a video whose file has left the disk being exported as a media that no longer holds one
        $videoFile = $this->registerFile($media->getVideoFilename(), 'public', $files);

        return [
            'title' => $media->getTitle(),
            // Exported so a round-trip leaves the public urls where they were, the import honouring it when it is still free (see GalleryMediaSlugger)
            'slug' => $media->getSlug(),
            'description' => $media->getDescription(),
            // What the site adds to a media of its own (see GalleryCustomizationProviderInterface), carried whole - the archive holds the payload without having to know its shape
            'data' => $media->getData(),
            'credits' => $media->getCredits(),
            'rightsReserved' => $media->isRightsReserved(),
            // Same as the category's: a media in the trash travels as one, files included, so nothing is lost and nothing is republished behind the admin's back
            'isDeleted' => $media->isDeleted(),
            // Hidden and printable states are exported, but not the edition, meaningless without its claimed rows
            'hidden' => $media->isHidden(),
            'printable' => $media->isPrintable(),
            // Watermark is not exported as it is already in the pixels, asking again would stamp it twice; type is exported for readers only
            'mediaType' => $media->getMediaType(),
            'externalUrl' => $media->getExternalUrl(),
            'position' => $media->getPosition(),
            // Exported file name, so import restores the same url instead of Vich generating a new one with a uniqid
            'filename' => $media->getFilename(),
            // Vich no longer stamping the imported media with a date of its own, this is the only thing left to date it by - and what the sitemap reads (see GallerySitemapProvider)
            'updatedAt' => $media->getUpdatedAt()?->format(\DateTimeInterface::ATOM),
            'file' => $storedFile,
        ] + array_filter([
            // Archives thumbnail and highres rather than recomputing them, which would halve resolution and lose the watermark pixels
            'thumbFile' => $this->registerFile($media->getThumbnailFilename(), 'public', $files),
            'highresFile' => $this->registerFile($media->getHighresFilename(), 'public', $files),
            // The private original is archived beside the stored file, so a round-trip does not lose it for later re-processing
            'originalFile' => $this->registerFile($media->getOriginalFilename(), GalleryMedia::ORIGINAL_DIRECTORY, $files),
            // The self-hosted video is archived with its still, being the one file that cannot be recovered elsewhere
            'videoFile' => $videoFile,
            'videoFilename' => null !== $videoFile ? $media->getVideoFilename() : null,
        ]);
    }

    // Registers a file for the zip and returns its archive name, prefixed against homonyms, or null when there is none on disk
    private function registerFile(?string $filename, string $root, array &$files): ?string
    {
        if (null === $filename) {
            return null;
        }

        $path = $this->projectDir . '/' . $root . '/' . $filename;
        if (!is_file($path)) {
            return null;
        }

        $archivePath = 'files/' . bin2hex(random_bytes(8)) . '_' . basename($filename);
        $files[$archivePath] = $path;

        return $archivePath;
    }
}
