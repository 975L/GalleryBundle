<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use c975L\GalleryBundle\Contract\AutomaticGalleryInterface;
use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Repository\GalleryCategoryRepository;
use c975L\GalleryBundle\Repository\GalleryMediaRepository;
use Symfony\Contracts\Service\ResetInterface;

// Single place handling automatic galleries, which hold no medias and must be handed their list for viewer, blocks and back-office
class GalleryAutomaticProvider implements ResetInterface
{
    /** @var array<string, AutomaticGalleryInterface> */
    private array $galleries = [];

    /** @param iterable<AutomaticGalleryInterface> $galleries */
    public function __construct(
        iterable $galleries,
        private readonly GalleryCategoryRepository $galleryCategoryRepository,
        private readonly GalleryMediaRepository $galleryMediaRepository,
    ) {
        foreach ($galleries as $gallery) {
            $this->galleries[$gallery->getKind()] = $gallery;
        }
    }

    // A category's shown medias, its own or its automatic kind's list, so screens need not know which
    /** @return list<GalleryMedia> */
    public function getMedias(GalleryCategory $category): array
    {
        $gallery = $this->gallery($category);

        return $gallery?->getMedias() ?? $this->galleryMediaRepository->findVisibleByCategory($category);
    }

    // Circular neighbours within an automatic gallery, itself when alone, null if not in it so the page uses its category
    /** @return ?array{previous: GalleryMedia, next: GalleryMedia} */
    public function findPreviousAndNext(GalleryMedia $media, GalleryCategory $category): ?array
    {
        $medias = $this->getMedias($category);
        $index = array_search($media, $medias, true);

        if (false === $index) {
            return null;
        }

        $count = count($medias);

        return [
            'previous' => $medias[($index - 1 + $count) % $count],
            'next' => $medias[($index + 1) % $count],
        ];
    }

    // Automatic gallery of a kind, created on first request, null if the feature is off, returned even when trashed for callers to filter
    public function ensureCategory(string $kind): ?GalleryCategory
    {
        $gallery = $this->galleries[$kind] ?? null;

        return null !== $gallery && $gallery->isAvailable()
            ? $this->galleryCategoryRepository->findOrCreateAutomatic($kind)
            : null;
    }

    // Automatic gallery named by a url, created on the way since it may be opened before the index; other slugs 404 without writing
    public function findAutomaticBySlug(string $slug): ?GalleryCategory
    {
        foreach (array_keys($this->galleries) as $kind) {
            if ($slug === $this->galleryCategoryRepository->automaticSlug($kind)) {
                $category = $this->ensureCategory($kind);

                return $slug === $category?->getSlug() ? $category : null;
            }
        }

        return null;
    }

    // The same for every kind installed, for the screens that list the galleries rather than render one
    public function ensureCategories(): void
    {
        foreach (array_keys($this->galleries) as $kind) {
            $this->ensureCategory($kind);
        }
    }

    // Listed galleries with automatic ones and their medias, creating missing rows only on the first render
    /** @param list<GalleryCategory> $categories @return list<GalleryCategory> */
    public function prepare(array $categories): array
    {
        // First thing done, and on the whole list handed over: the automatic galleries below have their own lists, but every other category still has a tile to draw
        $this->handCoverCandidates($categories);

        $added = false;
        foreach ($this->galleries as $kind => $gallery) {
            $category = array_find($categories, static fn (GalleryCategory $listed): bool => $listed->getAutomaticKind() === $kind);

            if (null === $category) {
                $category = $this->ensureCategory($kind);

                // Trashed or hidden automatic galleries are not added back to the list, or the site would show what was taken off
                if (null === $category || $category->isDeleted() || $category->isHidden()) {
                    continue;
                }

                // Already listed when it was taken back from an ordinary gallery under its slug (see GalleryCategoryRepository::orphanOf), read before it carried the flag
                if (!\in_array($category, $categories, true)) {
                    $categories[] = $category;
                }
                $added = true;
            }

            $category->setAutomaticMedias($gallery->getMedias());
        }

        // Read back after creating a gallery so ordering follows the database collation, same as later renders, not a PHP comparator
        if ($added) {
            $this->galleryCategoryRepository->reset();
            $categories = $this->galleryCategoryRepository->findAllOrdered();
        }

        // Checked last: an automatic gallery row outlives its feature, and an emptied "gallery-latest-days" would keep an empty tile
        return array_values(array_filter($categories, $this->isStillOffered(...)));
    }

    // Whether the site still offers a category; an automatic one only while its kind says yes, an uninstalled kind being kept as ordinary
    private function isStillOffered(GalleryCategory $category): bool
    {
        $kind = $category->getAutomaticKind();

        return null === $kind || !isset($this->galleries[$kind]) || $this->galleries[$kind]->isAvailable();
    }

    // Hands automatic categories their lists, for callers with entities they did not read, such as the paginated back-office listing
    /** @param iterable<GalleryCategory> $categories */
    public function hydrate(iterable $categories): void
    {
        $listed = [];
        foreach ($categories as $category) {
            $gallery = $this->gallery($category);
            if (null !== $gallery) {
                $category->setAutomaticMedias($gallery->getMedias());
            }
            $listed[] = $category;
        }

        // The rows of that listing show a thumbnail and a media count, both read from the relation - one query per row without this
        $this->handCoverCandidates($listed);
    }

    // Provider of the category's kind, null for ordinary or uninstalled kinds, so removed bundles do not fatal public pages
    private function gallery(GalleryCategory $category): ?AutomaticGalleryInterface
    {
        $kind = $category->getAutomaticKind();

        return null === $kind ? null : ($this->galleries[$kind] ?? null);
    }

    // Visible counts and random media for listed categories in two queries, not in the repository the sitemap and menu picker also use
    /** @param list<GalleryCategory> $categories */
    private function handCoverCandidates(array $categories): void
    {
        $candidates = array_values(array_filter(
            $categories,
            static fn (GalleryCategory $category): bool => !$category->isAutomatic() && null !== $category->getId()
        ));

        if ([] === $candidates) {
            return;
        }

        $summaries = $this->galleryMediaRepository->summarizeVisibleByCategories($candidates);
        foreach ($candidates as $category) {
            $summary = $summaries[(int) $category->getId()] ?? ['count' => 0, 'media' => null];
            $category->setListingSummary($summary['count'], $summary['media']);
        }
    }

    // The lists only ever describe the request being rendered - dropped between two of them so a worker runtime (FrankenPHP, RoadRunner...) doesn't serve the next one the medias of the previous
    public function reset(): void
    {
        foreach ($this->galleries as $gallery) {
            if ($gallery instanceof ResetInterface) {
                $gallery->reset();
            }
        }
    }
}
