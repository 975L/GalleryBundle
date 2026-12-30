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

// Photographs flagged for sale across categories, gathered so visitors find what is sold on one page
class GalleryPrintableProvider implements AutomaticGalleryInterface, ResetInterface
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
        return GalleryCategory::AUTOMATIC_PRINTABLE;
    }

    // Offered only when the shop switch is on; closing the shop keeps the existing category, trashing it being an admin's choice
    public function isAvailable(): bool
    {
        return true === $this->configService->get('gallery-print-enabled') && $this->getMax() > 0;
    }

    // Ceiling of photographs from its setting, empty or below one closing the gallery rather than defaulting
    public function getMax(): int
    {
        return max(0, (int) $this->configService->get('gallery-printable-max'));
    }

    // The photographs the gallery shows - read once per request, every screen showing them (the index tile, the page itself, a block) asking for the same list
    /** @return list<GalleryMedia> */
    public function getMedias(): array
    {
        return $this->medias ??= $this->galleryMediaRepository->findPrintable($this->getMax());
    }

    // The list only ever describes the request being rendered - dropped between two of them so a worker runtime (FrankenPHP, RoadRunner...) doesn't serve the next one the medias of the previous
    public function reset(): void
    {
        $this->medias = null;
    }
}
