<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Listener;

use c975L\GalleryBundle\Entity\GalleryMedia;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;

// Removes thumb, highres and original files Vich ignores, on replace or removal, before Vich clears the name (priority 100), deleting after postFlush
#[AsDoctrineListener(event: Events::preUpdate, priority: 100)]
#[AsDoctrineListener(event: Events::preRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
class GalleryMediaDerivativeCleanupListener
{
    /** @var string[] */
    private array $pendingRemovals = [];

    public function __construct(private readonly ParameterBagInterface $parameterBag)
    {
    }

    // Only when a new file is actually being uploaded - a plain metadata edit keeps its derivatives
    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof GalleryMedia || !$entity->getFile() instanceof File) {
            return;
        }

        $this->queueDerivatives($entity);
    }

    // Fired for a CRUD delete, a category cascade, and an orphanRemoval alike (see GalleryImportProvider replacing a category's medias)
    public function preRemove(PreRemoveEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof GalleryMedia) {
            return;
        }

        $this->queueDerivatives($entity);
    }

    // Queued as absolute paths rather than as names under one root: the derivatives sit in public/, the kept original outside it (see GalleryMedia::ORIGINAL_DIRECTORY), and both go the same way
    private function queueDerivatives(GalleryMedia $media): void
    {
        $projectDir = $this->parameterBag->get('kernel.project_dir');

        foreach ([$media->getThumbnailFilename(), $media->getHighresFilename()] as $filename) {
            if (null !== $filename) {
                $this->pendingRemovals[] = $projectDir . '/public/' . $filename;
            }
        }

        // Vich ignores the kept original, so it is deleted here or the heaviest, unlinked file would stay on disk
        if (null !== $media->getOriginalFilename()) {
            $this->pendingRemovals[] = $projectDir . '/' . GalleryMedia::ORIGINAL_DIRECTORY . '/' . $media->getOriginalFilename();
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if ([] === $this->pendingRemovals) {
            return;
        }

        $filesystem = new Filesystem();
        $filesystem->remove($this->pendingRemovals);

        // Removes a deleted category's directories once empty; one still holding files, which Vich may remove later, is left alone
        foreach ($this->emptyDirectories() as $directory) {
            $filesystem->remove($directory);
        }

        $this->pendingRemovals = [];
    }

    /** @return string[] */
    private function emptyDirectories(): array
    {
        $directories = array_unique(array_map(dirname(...), $this->pendingRemovals));

        return array_filter(
            $directories,
            static fn (string $directory): bool => is_dir($directory) && !new \FilesystemIterator($directory)->valid()
        );
    }
}
