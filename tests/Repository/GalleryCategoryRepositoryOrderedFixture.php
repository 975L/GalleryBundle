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
use c975L\GalleryBundle\Repository\GalleryCategoryRepository;

// Replaces the QueryBuilder read with a count stub so findAllOrdered() memoization and reset() run for real
class GalleryCategoryRepositoryOrderedFixture extends GalleryCategoryRepository
{
    public int $reads = 0;

    /** @param list<GalleryCategory> $categories */
    public function __construct(private readonly array $categories)
    {
    }

    /** @return list<GalleryCategory> */
    #[\Override]
    protected function orderedCategories(): array
    {
        ++$this->reads;

        return $this->categories;
    }
}
