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
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Overrides findOneBy() and getEntityManager() without the constructor, the private $translator set by reflection
class GalleryCategoryRepositoryFindOneByFixture extends GalleryCategoryRepository
{
    public function __construct(
        private readonly ?GalleryCategory $existingCategory,
        private readonly EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
        /** @var list<string> */
        private readonly array $takenSlugs = [],
        // What sits under a taken slug, an ordinary gallery unless a test needs another one
        private readonly ?\Closure $takenFactory = null,
    ) {
        new \ReflectionProperty(GalleryCategoryRepository::class, 'translator')->setValue($this, $translator);
    }

    // The slug lookup freeSlug() makes is answered from the taken list, everything else - the automatic and uncategorized flags - by the single category the fixture was given
    #[\Override]
    public function findOneBy(array $criteria, ?array $orderBy = null): ?object
    {
        if (isset($criteria['slug'])) {
            if (!\in_array($criteria['slug'], $this->takenSlugs, true)) {
                return null;
            }

            return null !== $this->takenFactory ? ($this->takenFactory)($criteria['slug']) : new GalleryCategory()->setSlug($criteria['slug']);
        }

        return $this->existingCategory;
    }

    #[\Override]
    protected function getEntityManager(): EntityManagerInterface
    {
        return $this->entityManager;
    }
}
