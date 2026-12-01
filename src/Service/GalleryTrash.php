<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\UiBundle\Repository\RatingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// The trash of the galleries and their medias, shared by the back office and the MCP tools: a row put in the trash keeps its files and its likes, a restored one answers again, a purged one leaves its url answering 410 for good and takes its likes with it
class GalleryTrash
{
    public function __construct(
        private readonly GalleryCategoryUrls $categoryUrls,
        private readonly GalleryUrlRedirector $urlRedirector,
        private readonly RatingRepository $ratingRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    // A gallery put in the trash, its medias keeping their own flag; "Non classé", the fallback of every upload, is kept and false told
    public function trashCategory(EntityManagerInterface $entityManager, GalleryCategory $category): bool
    {
        if ($category->isUncategorized()) {
            return false;
        }

        $category->setIsDeleted(true);
        $entityManager->flush();

        return true;
    }

    // A gallery brought back, a "gone" row an earlier purge left on its slug released so it does not shadow it
    public function restoreCategory(EntityManagerInterface $entityManager, GalleryCategory $category): void
    {
        $category->setIsDeleted(false);
        $entityManager->flush();

        if (\is_string($category->getSlug())) {
            $this->categoryUrls->release($entityManager, $category);
            $entityManager->flush();
        }
    }

    // A gallery removed for good with its medias and their files, its url tree answering 410 and their likes dropped once they are gone
    public function purgeCategory(EntityManagerInterface $entityManager, GalleryCategory $category): void
    {
        if (\is_string($category->getSlug())) {
            $this->urlRedirector->recordGoneTree($entityManager, $this->urlGenerator->generate('gallery_category', ['category' => $category->getSlug()]));
        }

        $mediaIds = self::ids($category->getMedias());
        $entityManager->remove($category);
        $entityManager->flush();
        $this->ratingRepository->deleteForOwners(GalleryMediaLikeCounter::OWNER_TYPE, $mediaIds);
    }

    // Medias put in the trash, the cover of their own gallery released so restoring one does not silently make it the cover again
    /** @param iterable<GalleryMedia> $medias */
    public function trashMedias(EntityManagerInterface $entityManager, iterable $medias, ?GalleryCategory $fallback = null): void
    {
        foreach ($medias as $media) {
            $owner = $media->getCategory() ?? $fallback;
            if ($owner?->getCoverMedia() === $media) {
                $owner->setCoverMedia(null);
            }
            $media->setIsDeleted(true);
        }
        $entityManager->flush();
    }

    // Medias brought back at the end of their gallery, an upload made meanwhile having perhaps taken their rank, their urls released
    /** @param iterable<GalleryMedia> $medias */
    public function restoreMedias(EntityManagerInterface $entityManager, GalleryCategory $category, iterable $medias): void
    {
        $next = 0;
        foreach ($category->getMedias() as $existing) {
            if (!$existing->isDeleted()) {
                $next = max($next, $existing->getPosition() + 1);
            }
        }

        foreach ($medias as $media) {
            $media->setIsDeleted(false)->setPosition($next++);
            $url = $this->mediaUrl($category, $media);
            if (null !== $url) {
                $this->urlRedirector->release($entityManager, $url);
            }
        }
        $entityManager->flush();
    }

    // Medias removed for good with their files, their urls answering 410 and their likes dropped once they are gone
    /** @param iterable<GalleryMedia> $medias */
    public function purgeMedias(EntityManagerInterface $entityManager, GalleryCategory $category, iterable $medias): void
    {
        foreach ($medias as $media) {
            $url = $this->mediaUrl($category, $media);
            if (null !== $url) {
                $this->urlRedirector->recordGone($entityManager, $url);
            }
            $entityManager->remove($media);
        }

        // Read before the flush, which nulls the identifier of everything it deletes
        $mediaIds = self::ids($medias);
        $entityManager->flush();
        $this->ratingRepository->deleteForOwners(GalleryMediaLikeCounter::OWNER_TYPE, $mediaIds);
    }

    // The public url of a media, null for one stored before slugs existed
    private function mediaUrl(GalleryCategory $category, GalleryMedia $media): ?string
    {
        return \is_string($category->getSlug()) && \is_string($media->getSlug())
            ? $this->urlGenerator->generate('gallery_media', ['category' => $category->getSlug(), 'slug' => $media->getSlug()])
            : null;
    }

    // The ids of medias still saved
    /**
     * @param iterable<GalleryMedia> $medias
     *
     * @return list<int>
     */
    private static function ids(iterable $medias): array
    {
        $ids = [];
        foreach ($medias as $media) {
            if (null !== $media->getId()) {
                $ids[] = $media->getId();
            }
        }

        return $ids;
    }
}
