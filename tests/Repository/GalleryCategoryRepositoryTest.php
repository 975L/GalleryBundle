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
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class GalleryCategoryRepositoryTest extends TestCase
{
    private function createTranslator(): TranslatorInterface
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return $translator;
    }

    // orphanOf() counts the medias of the gallery under the slug through the entity manager rather than reading its collection
    private function createEntityManager(int $medias = 0): EntityManagerInterface & MockObject
    {
        $mediaRepository = $this->createStub(EntityRepository::class);
        $mediaRepository->method('count')->willReturn($medias);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($mediaRepository);

        return $entityManager;
    }

    public function testFindOrCreateUncategorizedReturnsTheExistingOneWithoutPersistingAnything(): void
    {
        $existing = new GalleryCategory()->setUncategorized(true);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->never())->method('flush');

        $repository = new GalleryCategoryRepositoryFindOneByFixture($existing, $entityManager, $this->createTranslator());

        $this->assertSame($existing, $repository->findOrCreateUncategorized());
    }

    // The catch-all must always show, so one flagged some other way (fixture, import, query) is lifted out of the trash
    public function testFindOrCreateUncategorizedLiftsTheExistingOneOutOfTheTrash(): void
    {
        $existing = new GalleryCategory()->setUncategorized(true);
        $existing->setIsDeleted(true);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->once())->method('flush');

        $repository = new GalleryCategoryRepositoryFindOneByFixture($existing, $entityManager, $this->createTranslator());

        $this->assertSame($existing, $repository->findOrCreateUncategorized());
        $this->assertFalse($existing->isDeleted());
    }

    // Catch-all category a GalleryMedia falls back to when imported without a real one - created lazily, translated at creation time only
    public function testFindOrCreateUncategorizedCreatesAndPersistsATranslatedCategoryWhenNoneExists(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $persisted = null;
        $entityManager->expects($this->once())->method('persist')->with($this->callback(function (GalleryCategory $category) use (&$persisted) {
            $persisted = $category;

            return true;
        }));
        $entityManager->expects($this->once())->method('flush');

        $repository = new GalleryCategoryRepositoryFindOneByFixture(null, $entityManager, $this->createTranslator());
        $category = $repository->findOrCreateUncategorized();

        $this->assertSame($persisted, $category);
        $this->assertSame('non-classe', $category->getSlug());
        $this->assertSame('label.gallery_uncategorized', $category->getTitle());
        $this->assertTrue($category->isUncategorized());
    }

    // Nobody creates the gallery of the last additions: it is written the first time the galleries are listed, and read back every time after
    public function testFindOrCreateAutomaticCreatesAndPersistsATranslatedCategoryWhenNoneExists(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $persisted = null;
        $entityManager->expects($this->once())->method('persist')->with($this->callback(function (GalleryCategory $category) use (&$persisted) {
            $persisted = $category;

            return true;
        }));
        $entityManager->expects($this->once())->method('flush');

        $category = new GalleryCategoryRepositoryFindOneByFixture(null, $entityManager, $this->createTranslator())->findOrCreateAutomatic(GalleryCategory::AUTOMATIC_LATEST);

        $this->assertSame($persisted, $category);
        $this->assertSame('latest', $category->getSlug());
        $this->assertSame('label.gallery_latest_title', $category->getTitle());
        $this->assertTrue($category->isAutomatic());
    }

    // Moving it to the trash is the only way an admin has of being rid of it, so it is left exactly where it was put - unlike the catch-all above, which an upload has to be able to land on
    public function testFindOrCreateAutomaticLeavesATrashedOneInTheTrash(): void
    {
        $existing = new GalleryCategory()->setAutomaticKind(GalleryCategory::AUTOMATIC_LATEST);
        $existing->setIsDeleted(true);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->never())->method('flush');

        $repository = new GalleryCategoryRepositoryFindOneByFixture($existing, $entityManager, $this->createTranslator());

        $this->assertSame($existing, $repository->findOrCreateAutomatic(GalleryCategory::AUTOMATIC_LATEST));
        $this->assertTrue($existing->isDeleted());
    }

    // An empty ordinary gallery under the slug is the one a lost v1.12 flag left behind: it is flagged again, rather than a "latest-2" being written beside it
    public function testFindOrCreateAutomaticTakesBackAnEmptyGalleryUnderItsSlug(): void
    {
        $entityManager = $this->createEntityManager();
        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->once())->method('flush');

        $repository = new GalleryCategoryRepositoryFindOneByFixture(null, $entityManager, $this->createTranslator(), ['latest']);
        $category = $repository->findOrCreateAutomatic(GalleryCategory::AUTOMATIC_LATEST);

        $this->assertSame('latest', $category->getSlug());
        $this->assertSame(GalleryCategory::AUTOMATIC_LATEST, $category->getAutomaticKind());
    }

    // Each gallery under the slug that is not a leftover: the catch-all, another kind's automatic (no medias of its own, so the emptiness can't tell it apart), and one an admin put in the trash
    /** @return iterable<string, array{\Closure(string): GalleryCategory}> */
    public static function provideGalleriesNotTakenBack(): iterable
    {
        yield 'catch-all' => [static fn (string $slug): GalleryCategory => new GalleryCategory()->setSlug($slug)->setUncategorized(true)];
        yield 'another automatic' => [static fn (string $slug): GalleryCategory => new GalleryCategory()->setSlug($slug)->setAutomaticKind(GalleryCategory::AUTOMATIC_PRINTABLE)];
        yield 'trashed' => [static function (string $slug): GalleryCategory {
            $category = new GalleryCategory()->setSlug($slug);
            $category->setIsDeleted(true);

            return $category;
        }];
    }

    // Left as they are, and a "latest-2" written beside them as before
    #[DataProvider('provideGalleriesNotTakenBack')]
    public function testFindOrCreateAutomaticLeavesAGalleryThatIsNoLeftoverAlone(\Closure $takenFactory): void
    {
        $entityManager = $this->createEntityManager();
        $entityManager->expects($this->once())->method('persist');

        $repository = new GalleryCategoryRepositoryFindOneByFixture(null, $entityManager, $this->createTranslator(), ['latest'], $takenFactory);

        $this->assertSame('latest-2', $repository->findOrCreateAutomatic(GalleryCategory::AUTOMATIC_LATEST)->getSlug());
    }

    // Only "latest" lost its flag in the v1.12 migration: an empty "prints" is just as likely a gallery an admin named before filling it
    public function testFindOrCreateAutomaticTakesBackNoOtherKind(): void
    {
        $entityManager = $this->createEntityManager();
        $entityManager->expects($this->once())->method('persist');

        $repository = new GalleryCategoryRepositoryFindOneByFixture(null, $entityManager, $this->createTranslator(), ['prints']);

        $this->assertSame('prints-2', $repository->findOrCreateAutomatic(GalleryCategory::AUTOMATIC_PRINTABLE)->getSlug());
    }

    // A taken constant slug is suffixed until free, to avoid UniqueConstraintViolationException on every listing
    public function testFindOrCreateAutomaticSuffixesASlugAlreadyTaken(): void
    {
        $entityManager = $this->createEntityManager(1);
        $entityManager->expects($this->once())->method('persist');
        $entityManager->expects($this->once())->method('flush');

        $repository = new GalleryCategoryRepositoryFindOneByFixture(null, $entityManager, $this->createTranslator(), ['latest', 'latest-2']);

        $this->assertSame('latest-3', $repository->findOrCreateAutomatic(GalleryCategory::AUTOMATIC_LATEST)->getSlug());
    }

    // A site updated before the take-back has both: the suffixed automatic and the leftover under the base slug, handed over as a pair for gallery:automatic:dedupe to merge
    public function testFindAutomaticDuplicatePairsTheSuffixedOneWithTheLeftover(): void
    {
        $duplicate = new GalleryCategory()->setSlug('latest-2')->setAutomaticKind(GalleryCategory::AUTOMATIC_LATEST);
        $entityManager = $this->createEntityManager();
        $entityManager->expects($this->never())->method('flush');

        $repository = new GalleryCategoryRepositoryFindOneByFixture($duplicate, $entityManager, $this->createTranslator(), ['latest']);

        $pair = $repository->findAutomaticDuplicate(GalleryCategory::AUTOMATIC_LATEST);

        $this->assertNotNull($pair);
        $this->assertSame($duplicate, $pair[0]);
        $this->assertSame('latest', $pair[1]->getSlug());
    }

    // The automatic already under its own slug is the normal state, not a duplicate
    public function testFindAutomaticDuplicateFindsNothingWhenTheAutomaticHoldsTheSlug(): void
    {
        $automatic = new GalleryCategory()->setSlug('latest')->setAutomaticKind(GalleryCategory::AUTOMATIC_LATEST);
        $entityManager = $this->createEntityManager();
        $entityManager->expects($this->never())->method('flush');

        $repository = new GalleryCategoryRepositoryFindOneByFixture($automatic, $entityManager, $this->createTranslator(), ['latest']);

        $this->assertNull($repository->findAutomaticDuplicate(GalleryCategory::AUTOMATIC_LATEST));
    }

    // Same slug, same constraint, same suffixing - and the catch-all is the one an upload lands on, so failing to create it would leave the medias nowhere to go
    public function testFindOrCreateUncategorizedSuffixesASlugAlreadyTaken(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist');
        $entityManager->expects($this->once())->method('flush');

        $repository = new GalleryCategoryRepositoryFindOneByFixture(null, $entityManager, $this->createTranslator(), ['non-classe']);

        $this->assertSame('non-classe-2', $repository->findOrCreateUncategorized()->getSlug());
    }

    // The six callers are spread over services that know nothing of each other, and a page carrying a gallery block under a menu pointing at a category went through the very same query once for each of them
    public function testFindAllOrderedReadsTheDatabaseOnceForTheWholeRequest(): void
    {
        $repository = new GalleryCategoryRepositoryOrderedFixture([new GalleryCategory()]);

        $first = $repository->findAllOrdered();

        $this->assertSame($first, $repository->findAllOrdered());
        $this->assertSame(1, $repository->reads);
    }

    // A listing that found nothing is still a listing that ran: asking again would read an empty table once per caller
    public function testFindAllOrderedRemembersThatItFoundNothing(): void
    {
        $repository = new GalleryCategoryRepositoryOrderedFixture([]);

        $repository->findAllOrdered();
        $repository->findAllOrdered();

        $this->assertSame(1, $repository->reads);
    }

    // Dropped between two messages of a worker, where the same repository serves requests minutes apart - a category added meanwhile would otherwise stay out of the list for as long as the process lives
    public function testResetSendsTheNextCallBackToTheDatabase(): void
    {
        $repository = new GalleryCategoryRepositoryOrderedFixture([new GalleryCategory()]);

        $repository->findAllOrdered();
        $repository->reset();
        $repository->findAllOrdered();

        $this->assertSame(2, $repository->reads);
    }
}
