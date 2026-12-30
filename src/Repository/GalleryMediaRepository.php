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
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GalleryMedia>
 */
class GalleryMediaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GalleryMedia::class);
    }

    // What the back-office grid lists, the trash left out of it - a hidden media stays in it, an admin having to see what he has masked (findVisibleByCategory() below is what the public reads)
    /** @return GalleryMedia[] */
    public function findByCategory(GalleryCategory $category): array
    {
        return $this->findBy(['category' => $category, 'isDeleted' => false], ['position' => 'ASC', 'id' => 'ASC']);
    }

    // The same list, hidden medias left out too - what every public read asks for, the back-office grid keeping findByCategory() above so an admin still sees what he has masked
    /** @return list<GalleryMedia> */
    public function findVisibleByCategory(GalleryCategory $category): array
    {
        return $this->visibleMediasOf([$category]);
    }

    // One page of a category's public grid, read in SQL rather than cut out of the whole list - a gallery of thousands of photographs reads sixty of them per page scrolled
    /** @return list<GalleryMedia> */
    public function findVisiblePage(GalleryCategory $category, int $offset, int $limit): array
    {
        return $this->visibleQueryBuilder([$category])
            ->setFirstResult(max(0, $offset))
            ->setMaxResults(max(1, $limit))
            ->getQuery()
            ->getResult()
        ;
    }

    // Visible media count and one random media per category, in two queries whatever the library size, empty categories absent
    /**
     * @param list<GalleryCategory> $categories
     *
     * @return array<int, array{count: int, media: ?GalleryMedia}>
     */
    public function summarizeVisibleByCategories(array $categories): array
    {
        if ([] === $categories) {
            return [];
        }

        $rows = $this->visibleSummaryRows(array_map(static fn (GalleryCategory $category): int => (int) $category->getId(), $categories));

        // The drawn medias read in one go, then handed back under their category
        $medias = [];
        foreach ($this->findMediasById(array_map(static fn (array $row): int => (int) $row['media'], $rows)) as $media) {
            $medias[(int) $media->getId()] = $media;
        }

        $summaries = [];
        foreach ($rows as $row) {
            $summaries[(int) $row['category']] = ['count' => (int) $row['total'], 'media' => $medias[(int) $row['media']] ?? null];
        }

        return $summaries;
    }

    // One row per category: its visible count and one visible media drawn at random, both counted by the database (window functions, MariaDB 10.2 / MySQL 8 / SQLite 3.25)
    /**
     * @param list<int> $categoryIds
     *
     * @return list<array<string, int|string>>
     */
    protected function visibleSummaryRows(array $categoryIds): array
    {
        $connection = $this->getEntityManager()->getConnection();

        return $connection->fetchAllAssociative(
            'SELECT category, media, total FROM (SELECT category_id AS category, id AS media, COUNT(*) OVER (PARTITION BY category_id) AS total, ROW_NUMBER() OVER (PARTITION BY category_id ORDER BY ' . static::randomFunction($connection->getDatabasePlatform()) . ') AS draw FROM gallery_media WHERE category_id IN (:categories) AND is_deleted = 0 AND hidden = 0) drawn WHERE draw = 1',
            ['categories' => $categoryIds],
            ['categories' => ArrayParameterType::INTEGER],
        );
    }

    // The SQL random function of the platform: RAND() on MariaDB / MySQL, RANDOM() on SQLite and PostgreSQL (a demo database, a test suite)
    protected static function randomFunction(AbstractPlatform $platform): string
    {
        return $platform instanceof AbstractMySQLPlatform ? 'RAND()' : 'RANDOM()';
    }

    // The medias of a list of ids, in no particular order
    /**
     * @param list<int> $ids
     *
     * @return list<GalleryMedia>
     */
    protected function findMediasById(array $ids): array
    {
        return [] === $ids ? [] : $this->findBy(['id' => $ids]);
    }

    // The read itself, apart from findVisibleByCategory() so a test hands the rows over without a database (same shape as latestMedias() below)
    /**
     * @param list<GalleryCategory> $categories
     *
     * @return list<GalleryMedia>
     */
    protected function visibleMediasOf(array $categories): array
    {
        return $this->visibleQueryBuilder($categories)->getQuery()->getResult();
    }

    // The public grid's medias of some categories, in its order
    /** @param list<GalleryCategory> $categories */
    private function visibleQueryBuilder(array $categories): QueryBuilder
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.category IN (:categories)')
            ->andWhere('m.isDeleted = false')
            // A hidden media is off every public page while staying whole in the back-office - the trash is where what is being removed goes, this is where what is kept and not shown stays
            ->andWhere('m.hidden = false')
            ->setParameter('categories', $categories)
            ->orderBy('m.position', \SortDirection::Ascending)
            // Ties broken by id, as findAdjacent() and findEdge() do: each page of the grid is a read of its own, and a tie left to the database could list a photograph twice and another never
            ->addOrderBy('m.id', \SortDirection::Ascending)
        ;
    }

    // Rows naming a file (image or self-hosted video) for the disk health check, the trash being excluded
    /** @return GalleryMedia[] */
    public function findWithFilename(): array
    {
        return $this->createQueryBuilder('m')
            ->where('m.isDeleted = false')
            // Parenthesised by hand: andWhere() joins with AND without bracketing what it is given, and an unbracketed OR would bind looser than it and let the trash back in
            ->andWhere('(m.filename IS NOT NULL AND m.filename != :empty) OR (m.videoFilename IS NOT NULL AND m.videoFilename != :empty)')
            ->setParameter('empty', '')
            ->orderBy('m.filename', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;
    }

    // Medias of the last calendar days, falling back to the last day with additions so the tile never vanishes, capped against bulk imports
    /** @return list<GalleryMedia> */
    public function findLatest(int $days, int $max): array
    {
        if ($days < 1 || $max < 1) {
            return [];
        }

        // Today counts as one of them, so a seven-day window opens six days back
        $since = new \DateTimeImmutable('today')->modify(sprintf('-%d days', $days - 1));

        $medias = $this->latestMedias($since, $max);
        if ([] !== $medias) {
            return $medias;
        }

        // Nothing this week: the most recent media names the day the gallery falls back on, and that day alone - being the most recent one, "since its morning" holds exactly it
        $last = $this->latestMedias(null, 1)[0] ?? null;
        $day = $last?->getCreatedAt()?->setTime(0, 0);

        return null === $day ? [] : $this->latestMedias($day, $max);
    }

    // The most recently added medias whatever their date, most recent first - what the Atom feed lists (see GalleryFeedProvider)
    /** @return list<GalleryMedia> */
    public function findRecent(int $limit): array
    {
        return $this->latestMedias(null, $limit);
    }

    // Latest medias, excluding trashed, hidden-category and automatic-category ones, so nothing off the site shows or feeds itself
    /** @return list<GalleryMedia> */
    protected function latestMedias(?\DateTimeImmutable $since, int $limit): array
    {
        $qb = $this->createQueryBuilder('m')
            ->innerJoin('m.category', 'c')
            ->addSelect('c')
            ->where('m.isDeleted = false')
            ->andWhere('m.hidden = false')
            ->andWhere('c.isDeleted = false')
            ->andWhere('c.hidden = false')
            ->andWhere('c.automaticKind IS NULL')
            ->orderBy('m.createdAt', \SortDirection::Descending)
            ->addOrderBy('m.id', \SortDirection::Descending)
            ->setMaxResults($limit)
        ;

        if (null !== $since) {
            $qb->andWhere('m.createdAt >= :since')->setParameter('since', $since);
        }

        return $qb->getQuery()->getResult();
    }

    // The oldest photograph never posted on the social networks, null once all of them were - oldest first, so a newly added photograph waits its turn rather than cutting in (see GallerySocialContentSource)
    /**
     * @param list<string> $excludedIds
     * @param list<string> $categoryIds
     */
    public function findNextToPost(array $excludedIds, array $categoryIds = []): ?GalleryMedia
    {
        return $this->postableQuery($excludedIds, $categoryIds)
            ->orderBy('m.createdAt', \SortDirection::Ascending)
            ->addOrderBy('m.id', \SortDirection::Ascending)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    // The photographs not posted yet, the latest first - what a post's content is chosen among
    /**
     * @param list<string> $excludedIds
     * @param list<string> $categoryIds
     *
     * @return list<GalleryMedia>
     */
    public function findPostableLatest(array $excludedIds, array $categoryIds, int $limit): array
    {
        return $this->postableQuery($excludedIds, $categoryIds)
            ->orderBy('m.createdAt', \SortDirection::Descending)
            ->addOrderBy('m.id', \SortDirection::Descending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    // The ids of every photograph not posted yet, for a draw at random among them - loading the photographs themselves to pick one would read the whole library
    /**
     * @param list<string> $excludedIds
     * @param list<string> $categoryIds
     *
     * @return list<int>
     */
    public function findPostableIds(array $excludedIds, array $categoryIds = []): array
    {
        return array_map(intval(...), $this->postableQuery($excludedIds, $categoryIds)->select('m.id')->getQuery()->getSingleColumnResult());
    }

    // One photograph read again when its post is published, null once it can no longer be: a gallery masked since the post was prepared takes it off the networks too
    public function findPostable(int $id): ?GalleryMedia
    {
        return $this->postableQuery()
            ->andWhere('m.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    // Medias eligible for social posting, excluding already posted ones and those without image, a video going out by its still
    /**
     * @param list<string> $excludedIds
     * @param list<string> $categoryIds
     */
    private function postableQuery(array $excludedIds = [], array $categoryIds = []): QueryBuilder
    {
        $qb = $this->createQueryBuilder('m')
            ->innerJoin('m.category', 'c')
            ->addSelect('c')
            ->where('m.isDeleted = false')
            ->andWhere('m.hidden = false')
            ->andWhere('m.filename IS NOT NULL')
            ->andWhere('c.isDeleted = false')
            ->andWhere('c.hidden = false')
            ->andWhere('c.automaticKind IS NULL')
        ;

        if ([] !== $excludedIds) {
            $qb->andWhere('m.id NOT IN (:excluded)')->setParameter('excluded', array_map(intval(...), $excludedIds));
        }

        if ([] !== $categoryIds) {
            $qb->andWhere('c.id IN (:categories)')->setParameter('categories', array_map(intval(...), $categoryIds));
        }

        return $qb;
    }

    // Photographs and uploaded videos pickable by another bundle, latest first, searched by title, slug or category title
    /** @return list<GalleryMedia> */
    public function findPickable(string $search, int $limit): array
    {
        $qb = $this->createQueryBuilder('m')
            ->innerJoin('m.category', 'c')
            ->addSelect('c')
            ->where('m.isDeleted = false')
            ->andWhere('m.hidden = false')
            ->andWhere('(m.mediaType = :image AND m.filename IS NOT NULL) OR (m.mediaType = :video AND m.videoFilename IS NOT NULL)')
            ->andWhere('c.isDeleted = false')
            ->andWhere('c.hidden = false')
            ->setParameter('image', GalleryMedia::MEDIA_TYPE_IMAGE)
            ->setParameter('video', GalleryMedia::MEDIA_TYPE_VIDEO)
            ->orderBy('m.createdAt', \SortDirection::Descending)
            ->addOrderBy('m.id', \SortDirection::Descending)
            ->setMaxResults(max(1, $limit))
        ;

        if ('' !== $search) {
            $qb->andWhere('m.title LIKE :search OR m.slug LIKE :search OR c.title LIKE :search')->setParameter('search', '%' . addcslashes($search, '%_') . '%');
        }

        return $qb->getQuery()->getResult();
    }

    // Printable photographs read from the flag only, since isPrintable() would open every file; too-small ones are just not offered on their page
    /** @return list<GalleryMedia> */
    public function findPrintable(int $max): array
    {
        if ($max < 1) {
            return [];
        }

        return $this->createQueryBuilder('m')
            ->innerJoin('m.category', 'c')
            ->addSelect('c')
            ->where('m.isDeleted = false')
            ->andWhere('m.hidden = false')
            ->andWhere('m.printable = true')
            ->andWhere('m.mediaType = :image')
            ->andWhere('c.isDeleted = false')
            ->andWhere('c.hidden = false')
            ->andWhere('c.automaticKind IS NULL')
            ->setParameter('image', GalleryMedia::MEDIA_TYPE_IMAGE)
            ->orderBy('m.position', \SortDirection::Ascending)
            ->addOrderBy('m.createdAt', \SortDirection::Descending)
            ->addOrderBy('m.id', \SortDirection::Descending)
            ->setMaxResults($max)
            ->getQuery()
            ->getResult()
        ;
    }

    // Public media lookup by category and slug, unfiltered so trashed answers 410 and hidden 404 in the controller
    public function findOneBySlugInCategory(GalleryCategory $category, string $slug): ?GalleryMedia
    {
        return $this->findOneBy(['category' => $category, 'slug' => $slug]);
    }

    // Previous and next within the category by two indexed queries, wrapping around and falling back to itself when alone
    public function findPreviousAndNext(GalleryMedia $media): array
    {
        $category = $media->getCategory();

        return [
            'previous' => $this->findAdjacent($category, $media, 'previous') ?? $this->findEdge($category, 'last'),
            'next' => $this->findAdjacent($category, $media, 'next') ?? $this->findEdge($category, 'first'),
        ];
    }

    protected function findAdjacent(GalleryCategory $category, GalleryMedia $media, string $direction): ?GalleryMedia
    {
        $qb = $this->createQueryBuilder('p')
            ->where('p.category = :category')
            ->andWhere('p != :media')
            ->andWhere('p.isDeleted = false')
            ->andWhere('p.hidden = false')
            ->setParameter('category', $category)
            ->setParameter('media', $media)
            ->setParameter('position', $media->getPosition())
            ->setParameter('id', $media->getId())
            ->setMaxResults(1)
        ;

        if ('next' === $direction) {
            $qb->andWhere('p.position > :position OR (p.position = :position AND p.id > :id)')
                ->orderBy('p.position', \SortDirection::Ascending)->addOrderBy('p.id', \SortDirection::Ascending);
        } else {
            $qb->andWhere('p.position < :position OR (p.position = :position AND p.id < :id)')
                ->orderBy('p.position', \SortDirection::Descending)->addOrderBy('p.id', \SortDirection::Descending);
        }

        return $qb->getQuery()->getOneOrNullResult();
    }

    protected function findEdge(GalleryCategory $category, string $edge): ?GalleryMedia
    {
        $qb = $this->createQueryBuilder('p')
            ->where('p.category = :category')
            ->andWhere('p.isDeleted = false')
            ->andWhere('p.hidden = false')
            ->setParameter('category', $category)
            ->setMaxResults(1)
        ;

        if ('first' === $edge) {
            $qb->orderBy('p.position', \SortDirection::Ascending)->addOrderBy('p.id', \SortDirection::Ascending);
        } else {
            $qb->orderBy('p.position', \SortDirection::Descending)->addOrderBy('p.id', \SortDirection::Descending);
        }

        return $qb->getQuery()->getOneOrNullResult();
    }
}
