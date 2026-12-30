<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Twig\Extension;

use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Model\PrintOffer;
use c975L\GalleryBundle\Service\GalleryPrintService;
use c975L\GalleryBundle\Service\GalleryTranslator;
use Twig\Attribute\AsTwigFunction;

// Templates ask only whether a photo is for sale, all closed, unmarked, missing or unfit cases answering false
class GalleryPrintExtension
{
    public function __construct(
        private readonly GalleryPrintService $printService,
        private readonly GalleryTranslator $galleryTranslator,
    ) {
    }

    #[AsTwigFunction('gallery_print_available')]
    public function isPrintable(GalleryMedia $media): bool
    {
        return $this->printService->isPrintable($media);
    }

    // The sizes to show, cheapest first, so the page can state what a print starts at
    /** @return list<PrintOffer> */
    #[AsTwigFunction('gallery_print_offers')]
    public function getOffers(GalleryMedia $media): array
    {
        $offers = $this->printService->getOffers($media);

        // The single place public pages read formats, so translation is applied here, including paper names
        $this->galleryTranslator->apply(array_map(static fn (PrintOffer $offer) => $offer->format, $offers));

        usort($offers, static fn (PrintOffer $a, PrintOffer $b): int => (int) $a->format->getPrice() <=> (int) $b->format->getPrice());

        return $offers;
    }

    // Offers grouped by paper and sorted by price, paperless ones under an empty key shown as a flat list
    /** @return array<string, list<PrintOffer>> */
    #[AsTwigFunction('gallery_print_offers_by_paper')]
    public function getOffersByPaper(GalleryMedia $media): array
    {
        $grouped = [];

        foreach ($this->getOffers($media) as $offer) {
            $grouped[(string) $offer->format->getPaper()][] = $offer;
        }

        return $grouped;
    }

    // How many of an edition are left, null when the photograph is sold as an open one - the difference between a page that says "3 left of 30" and one that says nothing at all
    #[AsTwigFunction('gallery_print_remaining')]
    public function getRemaining(GalleryMedia $media): ?int
    {
        return $this->printService->getRemaining($media);
    }
}
