<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Tests\Repository;

use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Repository\GalleryMediaRepository;

// Applies the same filtering and ordering in memory so findLatest()'s window and fallback run for real
class GalleryMediaRepositoryLatestFixture extends GalleryMediaRepository
{
    public function __construct(private readonly array $medias)
    {
    }

    #[\Override]
    protected function latestMedias(?\DateTimeImmutable $since, int $limit): array
    {
        $medias = array_filter(
            $this->medias,
            static fn (GalleryMedia $media): bool => null === $since || $media->getCreatedAt() >= $since
        );

        usort($medias, static fn (GalleryMedia $a, GalleryMedia $b): int => $b->getCreatedAt() <=> $a->getCreatedAt());

        return \array_slice($medias, 0, $limit);
    }
}
