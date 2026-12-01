<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// What the gallery tools share: the role of the screen, a gallery or a media found in or out of the trash, the constraints run before the flush
class GalleryRows
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly McpGuard $guard,
    ) {
    }

    // The galleries are the editor's, as on their screens
    public function editor(): void
    {
        $this->guard->role('site-role-editor', 'This account may not work on the galleries.');
    }

    // Showing, hiding, deleting and selling are the administrator's for an agent, one role above their screens, which leave only the purge to the administrator
    public function admin(): void
    {
        $this->guard->role('site-role-admin', 'Only an administrator shows, hides, deletes or sells in the galleries.');
    }

    // A gallery by its id, in the trash or out of it as asked
    public function category(int $id, bool $trashed = false): GalleryCategory
    {
        $category = $this->entityManager->find(GalleryCategory::class, $id);
        if (!$category instanceof GalleryCategory || $category->isDeleted() !== $trashed) {
            throw new ToolCallException(sprintf('No gallery %d%s.', $id, $trashed ? ' in the trash' : ''));
        }

        return $category;
    }

    // A media by its id, in the trash or out of it as asked, its gallery out of the trash
    public function media(int $id, bool $trashed = false): GalleryMedia
    {
        $media = $this->entityManager->find(GalleryMedia::class, $id);
        if (!$media instanceof GalleryMedia || $media->isDeleted() !== $trashed || !$media->getCategory() instanceof GalleryCategory || $media->getCategory()->isDeleted()) {
            throw new ToolCallException(sprintf('No media %d%s.', $id, $trashed ? ' in the trash' : ''));
        }

        return $media;
    }

    // A row checked as its form checks it, then saved
    public function save(object $row): void
    {
        $this->guard->valid($row);
        $this->entityManager->flush();
    }

    // The kind an agent names, gallery or media
    public static function kind(string $kind): string
    {
        return \in_array($kind, ['gallery', 'media'], true) ? $kind : throw new ToolCallException('The kind is gallery or media.');
    }
}
