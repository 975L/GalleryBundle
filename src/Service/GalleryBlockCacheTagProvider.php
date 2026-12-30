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
use c975L\GalleryBundle\Repository\GalleryCategoryRepository;
use c975L\UiBundle\Contract\BlockCacheTagProviderInterface;
use c975L\UiBundle\Entity\Block;

// Blocks resolve content at render with no Block event, so their entries carry the tag dropped on gallery, photo or setting changes
class GalleryBlockCacheTagProvider implements BlockCacheTagProviderInterface
{
    public function __construct(
        private readonly GalleryCategoryRepository $galleryCategoryRepository,
        private readonly GalleryLatestProvider $latestProvider,
    ) {
    }

    public function getCacheTagResolvers(): array
    {
        return [
            'gallery_categories' => $this->resolveCategories(...),
            'gallery_medias' => $this->resolveMedias(...),
        ];
    }

    // Not cached while the latest additions gallery is offered, as its list moves with time and entries never expire
    /**
     * @return string[]|null
     */
    private function resolveCategories(Block $block): ?array
    {
        if ($this->latestProvider->isAvailable()) {
            return null;
        }

        // A coverless gallery draws a random tile which caching would freeze; automatic ones are excluded, coverMedia being already joined
        foreach ($this->galleryCategoryRepository->findAllOrdered() as $category) {
            $cover = $category->getCoverMedia();

            if (!$category->isAutomatic() && (null === $cover || $cover->isDeleted() || $cover->isHidden())) {
                return null;
            }
        }

        return [GalleryBlockCacheInvalidator::CACHE_TAG_GALLERIES];
    }

    // No caching for randomly drawn galleries or the latest additions one; any other change drops the tag
    /**
     * @return string[]|null
     */
    private function resolveMedias(Block $block): ?array
    {
        $data = $block->getData();

        if (true === ($data['random'] ?? false)) {
            return null;
        }

        return $this->isLatest((string) ($data['categorySlug'] ?? '')) ? null : [GalleryBlockCacheInvalidator::CACHE_TAG_GALLERIES];
    }

    // Uses the request-memoized list the block extension resolves slugs against, avoiding one findOneBySlug() query per block
    private function isLatest(string $slug): bool
    {
        if ('' === $slug) {
            return false;
        }

        foreach ($this->galleryCategoryRepository->findAllOrdered() as $category) {
            if ($category->getSlug() === $slug) {
                return GalleryCategory::AUTOMATIC_LATEST === $category->getAutomaticKind();
            }
        }

        return false;
    }
}
