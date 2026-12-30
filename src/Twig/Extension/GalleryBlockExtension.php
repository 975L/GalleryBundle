<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Twig\Extension;

use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Repository\GalleryCategoryRepository;
use c975L\GalleryBundle\Service\GalleryAutomaticProvider;
use c975L\GalleryBundle\Service\GalleryTranslator;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Attribute\AsTwigFunction;

// Resolves block content at render time, blocks storing only what to show so they never go stale
class GalleryBlockExtension implements ResetInterface
{
    /** @var ?list<GalleryCategory> */
    private ?array $categories = null;

    public function __construct(
        private readonly GalleryAutomaticProvider $automaticProvider,
        private readonly GalleryCategoryRepository $categoryRepository,
        private readonly GalleryTranslator $galleryTranslator,
    ) {
    }

    /**
     * @return list<GalleryCategory>
     */
    #[AsTwigFunction('gallery_block_categories')]
    public function getCategories(?int $max = null): array
    {
        $categories = $this->loadCategories();

        // Automatic galleries are floated before cutting the list, or a six category limit could drop them
        $automatic = array_values(array_filter($categories, static fn (GalleryCategory $category): bool => $category->isAutomatic()));
        $ordinary = array_values(array_filter($categories, static fn (GalleryCategory $category): bool => !$category->isAutomatic()));
        $categories = [...$automatic, ...$ordinary];

        // A maximum of zero or below, stored before the form bounded it, means no maximum rather than an emptied or truncated list
        $categories = null !== $max && $max > 0 ? \array_slice($categories, 0, $max) : $categories;

        // Lays the read language over gallery names, or rails on "/en/" would stay in the writing language
        $this->galleryTranslator->apply($categories);

        return $categories;
    }

    // Null category renders nothing; shuffle happens before the maximum so random picks come from the whole category
    /** @return array{category: ?GalleryCategory, medias: list<GalleryMedia>} */
    #[AsTwigFunction('gallery_block_medias')]
    public function getMedias(?string $categorySlug, ?int $max = null, bool $random = false): array
    {
        $category = null !== $categorySlug ? $this->findCategoryBySlug($categorySlug) : null;

        if (null === $category) {
            return ['category' => null, 'medias' => []];
        }

        // An automatic gallery block shows the latest additions or prints, its list being gathered rather than read
        $medias = $this->automaticProvider->getMedias($category);

        if ($random) {
            shuffle($medias);
        }

        $medias = null !== $max && $max > 0 ? \array_slice($medias, 0, $max) : $medias;

        $this->galleryTranslator->apply([$category, ...$medias]);

        return [
            'category' => $category,
            'medias' => $medias,
        ];
    }

    // Ordered list read once per request with coverMedia joined, avoiding one query per gallery block
    /** @return list<GalleryCategory> */
    private function loadCategories(): array
    {
        // Automatic galleries are listed like others, holding the medias they show
        return $this->categories ??= $this->automaticProvider->prepare($this->categoryRepository->findAllOrdered());
    }

    private function findCategoryBySlug(string $slug): ?GalleryCategory
    {
        foreach ($this->loadCategories() as $category) {
            if ($slug === $category->getSlug()) {
                return $category;
            }
        }

        return null;
    }

    // The list only ever describes the request being rendered - dropped between two of them so a worker runtime (FrankenPHP, RoadRunner...) doesn't serve the next one the categories of the previous
    public function reset(): void
    {
        $this->categories = null;
    }
}
