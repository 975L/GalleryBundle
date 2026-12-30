<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\GalleryBundle\Contract\AutomaticGalleryInterface;
use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Repository\GalleryMediaRepository;
use Symfony\Contracts\Service\ResetInterface;

// Latest additions gallery: medias of the last days with additions from any category, plumbing left to GalleryAutomaticProvider
class GalleryLatestProvider implements AutomaticGalleryInterface, ResetInterface
{
    /** @var ?list<GalleryMedia> */
    private ?array $medias = null;

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly GalleryMediaRepository $galleryMediaRepository,
    ) {
    }

    public function getKind(): string
    {
        return GalleryCategory::AUTOMATIC_LATEST;
    }

    // Available as long as its two settings have values, any gallery having latest additions unlike prints
    public function isAvailable(): bool
    {
        return $this->getDays() > 0 && $this->getMax() > 0;
    }

    // Days back and maximum count from their settings, nothing defaulted, an empty or below-one entry closing the gallery
    public function getDays(): int
    {
        return max(0, (int) $this->configService->get('gallery-latest-days'));
    }

    public function getMax(): int
    {
        return max(0, (int) $this->configService->get('gallery-latest-max'));
    }

    // The medias the gallery shows, most recent first - read once per request, every screen showing them (the index tile, the page itself, a block) asking for the same list
    /** @return list<GalleryMedia> */
    public function getMedias(): array
    {
        return $this->medias ??= $this->galleryMediaRepository->findLatest($this->getDays(), $this->getMax());
    }

    // The same list grouped by day of addition for the back office, one heading per upload session
    /** @return list<array{day: \DateTimeImmutable, medias: list<GalleryMedia>}> */
    public function getMediasByDay(): array
    {
        $days = [];
        foreach ($this->getMedias() as $media) {
            $day = $media->getCreatedAt()?->format('Y-m-d') ?? '';
            $days[$day][] = $media;
        }

        $groups = [];
        foreach ($days as $day => $medias) {
            $groups[] = ['day' => new \DateTimeImmutable((string) $day), 'medias' => $medias];
        }

        return $groups;
    }

    // The list only ever describes the request being rendered - dropped between two of them so a worker runtime (FrankenPHP, RoadRunner...) doesn't serve the next one the medias of the previous
    public function reset(): void
    {
        $this->medias = null;
    }
}
