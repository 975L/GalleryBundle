<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Tests\Repository;

use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Repository\GalleryMediaRepository;

// Overrides findAdjacent()/findEdge() with the same ordering so wraparound and fallback run for real
class GalleryMediaRepositoryFindAdjacentFixture extends GalleryMediaRepository
{
    public function __construct(private readonly array $medias)
    {
    }

    #[\Override]
    protected function findAdjacent(GalleryCategory $category, GalleryMedia $media, string $direction): ?GalleryMedia
    {
        $ordered = $this->medias;
        usort($ordered, static fn (GalleryMedia $a, GalleryMedia $b): int => $a->getPosition() <=> $b->getPosition() ?: $a->getId() <=> $b->getId());

        $index = array_search($media, $ordered, true);
        if (false === $index) {
            return null;
        }

        return 'next' === $direction ? ($ordered[$index + 1] ?? null) : ($index > 0 ? $ordered[$index - 1] : null);
    }

    #[\Override]
    protected function findEdge(GalleryCategory $category, string $edge): ?GalleryMedia
    {
        if ([] === $this->medias) {
            return null;
        }

        $ordered = $this->medias;
        usort($ordered, static fn (GalleryMedia $a, GalleryMedia $b): int => $a->getPosition() <=> $b->getPosition() ?: $a->getId() <=> $b->getId());

        return 'first' === $edge ? $ordered[0] : $ordered[array_key_last($ordered)];
    }
}
