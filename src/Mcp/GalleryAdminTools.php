<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Mcp;

use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Repository\GalleryCategoryRepository;
use c975L\GalleryBundle\Service\GalleryEditions;
use c975L\GalleryBundle\Service\GalleryTrash;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// What only an administrator does to the galleries, through the services their screens use: a gallery or a media shown or hidden, put in the trash, restored, removed for good, and a media offered as prints
class GalleryAdminTools
{
    public function __construct(
        private readonly GalleryRows $rows,
        private readonly GalleryTrash $trash,
        private readonly GalleryEditions $editions,
        private readonly GalleryCategoryRepository $categoryRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // A gallery or a media shown on the site or hidden from it
    /**
     * @param string $kind   gallery or media
     * @param int    $id     id of the gallery or media
     * @param bool   $hidden true to hide it, false to show it
     *
     * @return array{id: int, hidden: bool}
     */
    public function visibility(string $kind, int $id, bool $hidden): array
    {
        $this->rows->admin();
        $row = 'gallery' === GalleryRows::kind($kind) ? $this->rows->category($id) : $this->rows->media($id);
        $row->setHidden($hidden);
        $this->rows->save($row);

        return ['id' => $id, 'hidden' => $row->isHidden()];
    }

    // A gallery or a media put in the trash, its files and likes kept, its page answering 410 until restored; "Non classé" kept
    /**
     * @param string $kind gallery or media
     * @param int    $id   id of the gallery or media
     *
     * @return array{id: int}
     */
    public function trash(string $kind, int $id): array
    {
        $this->rows->admin();
        if ('media' === GalleryRows::kind($kind)) {
            $this->trash->trashMedias($this->entityManager, [$this->rows->media($id)]);

            return ['id' => $id];
        }
        if (!$this->trash->trashCategory($this->entityManager, $this->rows->category($id))) {
            throw new ToolCallException('"Non classé" receives every upload and stays.');
        }

        return ['id' => $id];
    }

    // The galleries in the trash, or the medias of one gallery in its trash
    /**
     * @param ?int $gallery id of the gallery whose trashed medias are listed, none for the trashed galleries
     *
     * @return list<array{id: ?int, title: ?string}>
     */
    public function trashed(?int $gallery = null): array
    {
        $this->rows->admin();
        $rows = null === $gallery
            ? $this->categoryRepository->findBy(['isDeleted' => true], ['title' => 'ASC'])
            : array_filter($this->rows->category($gallery)->getMedias()->toArray(), static fn (GalleryMedia $media): bool => $media->isDeleted());

        return array_values(array_map(static fn (GalleryCategory | GalleryMedia $row): array => ['id' => $row->getId(), 'title' => $row->getTitle()], $rows));
    }

    // A gallery or a media of the trash brought back, a media at the end of its gallery
    /**
     * @param string $kind gallery or media
     * @param int    $id   id of the gallery or media in the trash
     *
     * @return array{id: int}
     */
    public function restore(string $kind, int $id): array
    {
        $this->rows->admin();
        if ('gallery' === GalleryRows::kind($kind)) {
            $this->trash->restoreCategory($this->entityManager, $this->rows->category($id, true));

            return ['id' => $id];
        }
        $media = $this->rows->media($id, true);
        $this->trash->restoreMedias($this->entityManager, $media->getCategory() ?? throw new ToolCallException('The media has no gallery.'), [$media]);

        return ['id' => $id];
    }

    // A gallery or a media of the trash removed for good with its files, its url answering 410 for good
    /**
     * @param string $kind gallery or media
     * @param int    $id   id of the gallery or media in the trash
     *
     * @return array{id: int}
     */
    public function purge(string $kind, int $id): array
    {
        $this->rows->admin();
        if ('gallery' === GalleryRows::kind($kind)) {
            $category = $this->rows->category($id, true);
            if ($category->isUncategorized()) {
                throw new ToolCallException('"Non classé" receives every upload and stays.');
            }
            $this->trash->purgeCategory($this->entityManager, $category);

            return ['id' => $id];
        }
        $media = $this->rows->media($id, true);
        $this->trash->purgeMedias($this->entityManager, $media->getCategory() ?? throw new ToolCallException('The media has no gallery.'), [$media]);

        return ['id' => $id];
    }

    // A media offered as prints or not, and its numbered edition announced once, never changed afterwards
    /**
     * @param int   $media       id of the media
     * @param ?bool $printable   whether prints of it are sold
     * @param ?int  $editionSize how many numbered prints its edition holds, 0 for an open one; frozen once announced
     *
     * @return array{id: int, printable: bool, editionSize: ?int}
     */
    public function sale(int $media, ?bool $printable = null, ?int $editionSize = null): array
    {
        $this->rows->admin();
        $found = $this->rows->media($media);
        if (null !== $printable) {
            $found->setPrintable($printable);
        }
        if (null !== $editionSize) {
            $previous = $found->getEditionSize();
            $found->setEditionSize($editionSize);
            if (!$this->editions->settle($found, $previous)) {
                throw new ToolCallException('The edition of this media is announced: its size no longer changes.');
            }
        }
        $this->rows->save($found);

        return ['id' => $media, 'printable' => $found->isPrintable(), 'editionSize' => $found->getEditionSize()];
    }
}
