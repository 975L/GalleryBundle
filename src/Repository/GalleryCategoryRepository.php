<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Repository;

use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @extends ServiceEntityRepository<GalleryCategory>
 */
class GalleryCategoryRepository extends ServiceEntityRepository implements ResetInterface
{
    private const string UNCATEGORIZED_SLUG = 'non-classe';

    // Url slug and title key of automatic galleries, set once then admin-renamable with a redirect; slugs are in English
    private const array AUTOMATIC_SLUGS = [
        GalleryCategory::AUTOMATIC_LATEST => 'latest',
        GalleryCategory::AUTOMATIC_PRINTABLE => 'prints',
    ];
    private const array AUTOMATIC_TITLES = [
        GalleryCategory::AUTOMATIC_LATEST => 'label.gallery_latest_title',
        GalleryCategory::AUTOMATIC_PRINTABLE => 'label.gallery_printable_title',
    ];

    // The ordered list, read once per request - see findAllOrdered()
    /** @var ?list<GalleryCategory> */
    private ?array $ordered = null;

    public function __construct(
        ManagerRegistry $registry,
        private readonly TranslatorInterface $translator,
    ) {
        parent::__construct($registry, GalleryCategory::class);
    }

    // Unfiltered so the front can answer 410 for trashed rows and the import cannot create a duplicate slug
    public function findOneBySlug(string $slug): ?GalleryCategory
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    // Listed categories by title with coverMedia joined, excluding trashed and hidden for all callers, memoized per request
    /** @return list<GalleryCategory> */
    public function findAllOrdered(): array
    {
        if (null !== $this->ordered) {
            return $this->ordered;
        }

        return $this->ordered = $this->orderedCategories();
    }

    // The read itself, apart from the memoization above so a test exercises one without going through the other (same shape as GalleryMediaRepository::latestMedias)
    /** @return list<GalleryCategory> */
    protected function orderedCategories(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.coverMedia', 'm')
            ->addSelect('m')
            ->andWhere('c.isDeleted = false')
            ->andWhere('c.hidden = false')
            ->orderBy('c.title', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;
    }

    // Dropped between two messages of a worker, where the same repository serves requests minutes apart - a category added meanwhile would otherwise stay out of the list for as long as the process lives
    public function reset(): void
    {
        $this->ordered = null;
    }

    // What the breadcrumb counts next to its home label - findAllOrdered()'s own count, without reading the rows, so neither the trash nor a masked gallery shows up in "79 galeries"
    public function countVisible(): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.isDeleted = false')
            ->andWhere('c.hidden = false')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    // Slug of an automatic gallery, custom kinds using their own kind string as slug and title
    public function automaticSlug(string $kind): string
    {
        return self::AUTOMATIC_SLUGS[$kind] ?? $kind;
    }

    // Creates the automatic gallery on first listing or url open, then a normal category; a trashed one stays trashed to allow refusing it
    public function findOrCreateAutomatic(string $kind): GalleryCategory
    {
        $category = $this->findOneBy(['automaticKind' => $kind]);
        if (null !== $category) {
            return $category;
        }

        $slug = $this->automaticSlug($kind);

        // The gallery a lost flag left behind is taken back rather than doubled (see orphanOf())
        $orphan = $this->orphanOf($kind, $slug);
        if (null !== $orphan) {
            $orphan->setAutomaticKind($kind);
            $this->getEntityManager()->flush();

            return $orphan;
        }

        // Translated at creation time only - like any other category it's a normal DB row afterwards, editable/renamable later from the Management CRUD
        $category = new GalleryCategory()
            ->setSlug($this->freeSlug($slug))
            ->setTitle($this->translator->trans(self::AUTOMATIC_TITLES[$kind] ?? $kind, [], 'gallery'))
            ->setAutomaticKind($kind)
        ;

        $em = $this->getEntityManager();
        $em->persist($category);
        $em->flush();

        return $category;
    }

    // The duplicate left by a lost flag paired with its leftover (duplicate first), or null; merging is c975l:gallery:automatic:dedupe's job
    /** @return ?array{GalleryCategory, GalleryCategory} */
    public function findAutomaticDuplicate(string $kind): ?array
    {
        $slug = $this->automaticSlug($kind);
        $duplicate = $this->findOneBy(['automaticKind' => $kind]);
        if (null === $duplicate || $slug === $duplicate->getSlug()) {
            return null;
        }

        $orphan = $this->orphanOf($kind, $slug);

        return null !== $orphan ? [$duplicate, $orphan] : null;
    }

    // v1.12 migration turned "latest" into an ordinary empty category; matches only that, never catch-all, other automatic or trashed ones
    private function orphanOf(string $kind, string $slug): ?GalleryCategory
    {
        if (GalleryCategory::AUTOMATIC_LATEST !== $kind) {
            return null;
        }

        $orphan = $this->findOneBySlug($slug);
        if (null === $orphan || $orphan->isUncategorized() || $orphan->isAutomatic() || $orphan->isDeleted()) {
            return null;
        }

        return 0 === $this->getEntityManager()->getRepository(GalleryMedia::class)->count(['category' => $orphan]) ? $orphan : null;
    }

    // Catch-all category for medias imported without one, created lazily and flushed so it is usable within the same request
    public function findOrCreateUncategorized(): GalleryCategory
    {
        // Restored from the trash since uploads land there and it must show; hidden is left as is, being an admin's choice
        $category = $this->findOneBy(['uncategorized' => true]);
        if (null !== $category) {
            if ($category->isDeleted()) {
                $category->setIsDeleted(false);
                $this->getEntityManager()->flush();
            }

            return $category;
        }

        // Translated at creation time only - like any other category it's a normal DB row afterwards, editable/renamable later from the Management CRUD
        $category = new GalleryCategory()
            ->setSlug($this->freeSlug(self::UNCATEGORIZED_SLUG))
            ->setTitle($this->translator->trans('label.gallery_uncategorized', [], 'gallery'))
            ->setUncategorized(true)
        ;

        $em = $this->getEntityManager();
        $em->persist($category);
        $em->flush();

        return $category;
    }

    // Suffixes an already taken constant slug until free, as the unique column would otherwise break every gallery listing
    private function freeSlug(string $slug): string
    {
        $free = $slug;
        $suffix = 1;
        while (null !== $this->findOneBySlug($free)) {
            $free = $slug . '-' . ++$suffix;
        }

        return $free;
    }
}
