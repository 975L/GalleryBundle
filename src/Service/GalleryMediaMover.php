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
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// Moves a media to another gallery with its files, a redirect and the ranks of both; the files move after the flush, so a failure moves nothing
#[AsDoctrineListener(event: Events::postFlush)]
class GalleryMediaMover
{
    // The folder every media name starts with, above this bundle's own directory
    private const string MEDIAS_ROOT = 'medias/';

    /** @var array<string, string> absolute path of a file waiting to be moved => where it goes */
    private array $pendingRenames = [];

    public function __construct(
        private readonly GalleryMediaSlugger $mediaSlugger,
        private readonly GalleryUrlRedirector $urlRedirector,
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // Moves a selection to another gallery, skipping duplicates and members, renumbering titles only if a root is given
    /**
     * @param iterable<GalleryMedia> $medias
     *
     * @return int how many actually moved, which is what the flash counts
     */
    public function move(EntityManagerInterface $entityManager, iterable $medias, GalleryCategory $target, ?string $titleRoot = null): int
    {
        $titleRoot = trim((string) $titleRoot);

        // Processed in grid order, the relation having no OrderBy, so ranks and numbered titles follow what the admin sees
        $medias = \is_array($medias) ? array_values($medias) : iterator_to_array($medias, false);
        usort($medias, static fn (GalleryMedia $first, GalleryMedia $second): int => $first->getPosition() <=> $second->getPosition());

        $position = $target->getNextMediaPosition();
        $sources = [];
        $moved = 0;

        foreach ($medias as $media) {
            $source = $media->getCategory();
            if ($source === $target) {
                continue;
            }

            $slug = $media->getSlug();
            $this->releaseCover($media, $source);

            // Added to the target before slugging; not removed from the source collection, as orphanRemoval would delete the moved row
            $target->addMedia($media);

            // The slug it had is honoured when the arrival gallery leaves it free, and suffixed when it does not - same answer an import gets for a name it carries
            $this->mediaSlugger->assign($media, $slug);
            $this->recordUrlChange($entityManager, $media, $source, $slug);

            $media->setPosition($position);
            if ('' !== $titleRoot) {
                $media->setTitle($titleRoot . ' ' . ($position + 1));
            }
            ++$position;

            $this->queueFiles($media, $target);

            if ($source instanceof GalleryCategory) {
                $sources[spl_object_id($source)] = $source;
            }
            ++$moved;
        }

        foreach ($sources as $source) {
            $this->renumber($source);
        }

        return $moved;
    }

    // After a form move, only files, cover and ranks remain, a rank typed by the admin being kept
    public function follow(GalleryMedia $media, ?GalleryCategory $source, bool $keepPosition = false): void
    {
        $target = $media->getCategory();
        if (!$target instanceof GalleryCategory || $target === $source) {
            return;
        }

        $this->releaseCover($media, $source);

        if (!$keepPosition) {
            $media->setPosition($target->getNextMediaPosition());
        }

        $this->queueFiles($media, $target);

        if ($source instanceof GalleryCategory) {
            $this->renumber($source);
        }
    }

    // The gallery would go on showing a cover it no longer holds - cleared exactly as a media put in the trash clears it (see GalleryCategoryCrudController::deleteMedias)
    private function releaseCover(GalleryMedia $media, ?GalleryCategory $source): void
    {
        if ($source?->getCoverMedia() === $media) {
            $source->setCoverMedia(null);
        }
    }

    // The media's page moves with it, its gallery's slug being the segment above its own - the old url is left redirecting to the new one, as a retitled media's is
    private function recordUrlChange(EntityManagerInterface $entityManager, GalleryMedia $media, ?GalleryCategory $source, ?string $slug): void
    {
        $moved = $this->mediaUrl($media->getCategory()?->getSlug(), $media->getSlug());

        // Frees a url left answering 410 by an earlier deletion, else it would shadow the arriving media
        $this->urlRedirector->release($entityManager, $moved);

        // A media stored before slugs existed has no old url to preserve - it simply starts being reachable under its new one
        if (!$source instanceof GalleryCategory || null === $slug) {
            return;
        }

        $this->urlRedirector->record($entityManager, $this->mediaUrl($source->getSlug(), $slug), $moved);
    }

    // Generated rather than concatenated, the first segment being the configured route prefix (see GalleryRoutePrefix)
    private function mediaUrl(?string $category, ?string $slug): string
    {
        return $this->urlGenerator->generate('gallery_media', ['category' => $category, 'slug' => $slug]);
    }

    // Renumbers the source gallery from zero after a move, unlike trashed medias which keep their rank to return to
    private function renumber(GalleryCategory $source): void
    {
        $medias = array_filter(
            $source->getMedias()->toArray(),
            static fn (GalleryMedia $media): bool => !$media->isDeleted() && $media->getCategory() === $source
        );

        usort($medias, static fn (GalleryMedia $first, GalleryMedia $second): int => $first->getPosition() <=> $second->getPosition());

        $position = 0;
        foreach ($medias as $media) {
            $media->setPosition($position++);
        }
    }

    // The media's files all follow it into its new gallery, only their directory changing as a name keeps its upload slug
    private function queueFiles(GalleryMedia $media, GalleryCategory $target): void
    {
        $directory = GalleryMedia::MEDIA_DIRECTORY . '/' . $target->getSlug();

        // A file replaced in the same save is left to Vich, or moving the old set would race with its removal
        if (!$media->getFile() instanceof File) {
            // Both are read off the stored file's own name (see GalleryMedia::getThumbnailFilename), so they are queued before it changes under them
            foreach ([$media->getThumbnailFilename(), $media->getHighresFilename()] as $filename) {
                $this->queue($filename, 'public/', $directory);
            }

            $media->setFilename($this->queue($media->getFilename(), 'public/', $directory));

            // Set apart from the chain above: unlike every other setter of the entity, this one answers nothing back
            $media->setOriginalFilename($this->queue($media->getOriginalFilename(), GalleryMedia::ORIGINAL_DIRECTORY . '/', $directory));
        }

        // Asked of itself, the media's own video being replaced without its image having been
        if (!$media->getVideoFile() instanceof File) {
            $media->setVideoFilename($this->queue($media->getVideoFilename(), 'public/', $directory));
        }
    }

    // Queues a file's move and returns its new name, null without one; names outside medias/gallery/ are left alone, a sandbox's parent folders kept
    private function queue(?string $filename, string $root, string $directory): ?string
    {
        $bundleDirectory = substr(GalleryMedia::MEDIA_DIRECTORY, \strlen(self::MEDIAS_ROOT));

        if (null === $filename || 1 !== preg_match('#^(' . preg_quote(self::MEDIAS_ROOT, '#') . '(?:[^/.][^/]*/)*?)' . preg_quote($bundleDirectory, '#') . '/#', $filename, $matches)) {
            return $filename;
        }

        $moved = $matches[1] . substr($directory, \strlen(self::MEDIAS_ROOT)) . '/' . basename($filename);
        if ($moved !== $filename) {
            $this->pendingRenames[$this->projectDir . '/' . $root . $filename] = $this->projectDir . '/' . $root . $moved;
        }

        return $moved;
    }

    // Files are renamed only after the rows are written, since a rename before a failed flush would orphan files
    public function postFlush(PostFlushEventArgs $args): void
    {
        if ([] === $this->pendingRenames) {
            return;
        }

        $filesystem = new Filesystem();
        foreach ($this->pendingRenames as $from => $to) {
            // A media whose file is already gone contributes nothing rather than failing the whole move - the same thing the archiver and the cleanup do with one
            if (is_file($from)) {
                $filesystem->mkdir(\dirname($to), 0755);
                $filesystem->rename($from, $to, true);
            }
        }

        // Removes the directories of a gallery left without medias, only once empty
        foreach ($this->emptyDirectories() as $directory) {
            $filesystem->remove($directory);
        }

        $this->pendingRenames = [];
    }

    /** @return string[] */
    private function emptyDirectories(): array
    {
        $directories = array_unique(array_map(dirname(...), array_keys($this->pendingRenames)));

        return array_filter(
            $directories,
            static fn (string $directory): bool => is_dir($directory) && !new \FilesystemIterator($directory)->valid()
        );
    }
}
