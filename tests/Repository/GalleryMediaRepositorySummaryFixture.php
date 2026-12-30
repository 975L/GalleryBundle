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
use Doctrine\DBAL\Platforms\AbstractPlatform;

// Rows are supplied instead of connection and ORM reads, so summarizeVisibleByCategories() pairing runs for real
class GalleryMediaRepositorySummaryFixture extends GalleryMediaRepository
{
    public int $reads = 0;

    /**
     * @param list<array<string, string>> $rows
     * @param list<GalleryMedia>          $medias
     */
    public function __construct(private readonly array $rows, private readonly array $medias)
    {
    }

    // Exposes the protected platform switch to the test
    public static function random(AbstractPlatform $platform): string
    {
        return static::randomFunction($platform);
    }

    #[\Override]
    protected function visibleSummaryRows(array $categoryIds): array
    {
        ++$this->reads;

        return $this->rows;
    }

    #[\Override]
    protected function findMediasById(array $ids): array
    {
        return $this->medias;
    }
}
