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
use c975L\GalleryBundle\Model\GalleryLicense;
use c975L\GalleryBundle\Service\GalleryMediaMover;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// What an editor sets on a gallery and its medias beyond their texts, as their screens do: a gallery's license, a media's rights, embed address, rank and gallery, a move carrying its files and leaving a redirect
class GalleryMediaTools
{
    public function __construct(
        private readonly GalleryRows $rows,
        private readonly GalleryMediaMover $mover,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // The license a gallery's medias are shared under
    /**
     * @param int    $gallery id of the gallery
     * @param string $license the license, "reserved" or one of the Creative Commons deeds listed when refused
     *
     * @return array{id: int, license: string}
     */
    public function license(int $gallery, string $license): array
    {
        $this->rows->editor();
        $found = $this->rows->category($gallery);
        if (!\in_array($license, GalleryLicense::all(), true)) {
            throw new ToolCallException(sprintf('The license is one of %s.', implode(', ', GalleryLicense::all())));
        }
        $found->setLicense($license);
        $this->rows->save($found);

        return ['id' => $gallery, 'license' => $found->getLicense()];
    }

    // A media's rights, embed address or rank changed, only those given, and the media moved to another gallery with its files when one is named, its rank then read in the arrival gallery
    /**
     * @param int     $media          id of the media
     * @param ?bool   $rightsReserved whether its rights are reserved, which keeps it from being downloaded
     * @param ?string $externalUrl    the address of the player of an embedded video, empty to clear it
     * @param ?int    $position       its rank in its gallery, the arrival one when it moves
     * @param ?int    $gallery        id of the gallery it moves to, its old url redirected; an automatic gallery holds none
     *
     * @return array{id: int, gallery: ?int}
     */
    public function settings(int $media, ?bool $rightsReserved = null, ?string $externalUrl = null, ?int $position = null, ?int $gallery = null): array
    {
        $this->rows->editor();
        $found = $this->rows->media($media);

        // The arrival gallery checked before anything changes, so a refused move writes nothing
        $target = null === $gallery ? null : $this->moveTarget($gallery);
        if (null !== $target && $target !== $found->getCategory()) {
            $this->mover->move($this->entityManager, [$found], $target);
        }
        if (null !== $rightsReserved) {
            $found->setRightsReserved($rightsReserved);
        }
        if (null !== $externalUrl) {
            $found->setExternalUrl('' === trim($externalUrl) ? null : trim($externalUrl));
        }
        if (null !== $position) {
            $found->setPosition($position);
        }
        $this->rows->save($found);

        return ['id' => $media, 'gallery' => $found->getCategory()?->getId()];
    }

    // A gallery a media moves to, never an automatic one, which shows medias it does not hold, nor one in the trash
    private function moveTarget(int $id): GalleryCategory
    {
        $target = $this->rows->category($id);
        if ($target->isAutomatic()) {
            throw new ToolCallException('An automatic gallery holds no media of its own.');
        }

        return $target;
    }
}
