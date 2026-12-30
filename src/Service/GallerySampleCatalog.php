<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use c975L\UiBundle\Registry\PlaceholderMediaRegistry;

// Demo gallery as plain data used by both showcase and demo fixtures, all visitor text being "gallery" domain keys
class GallerySampleCatalog
{
    // Every media of a made-up gallery says the same of who took it, there being no one to credit
    public const string CREDITS_KEY = 'label.gallery_sample_credits';

    public function __construct(
        private readonly PlaceholderMediaRegistry $placeholderMediaRegistry,
    ) {
    }

    // Three categories of four medias: the showcase reads the first three categories and the first four medias of one of them, so a thinner catalog would leave one of its two kinds half drawn.
    /** @return list<array{slug: string, title: string, medias: list<array{slug: string, title: string}>}> */
    public function getCategories(): array
    {
        return [
            [
                'slug' => 'paysages',
                'title' => 'label.gallery_sample_category_landscapes',
                'medias' => [
                    $this->media('cretes-au-matin', 'ridges'),
                    $this->media('lac-gele', 'frozen_lake'),
                    $this->media('foret-de-hetres', 'beeches'),
                    $this->media('orage-sur-la-vallee', 'storm'),
                ],
            ],
            [
                'slug' => 'architecture',
                'title' => 'label.gallery_sample_category_architecture',
                'medias' => [
                    $this->media('escalier-de-pierre', 'staircase'),
                    $this->media('verriere', 'glass_roof'),
                    $this->media('facade-ocre', 'facade'),
                    $this->media('passage-couvert', 'arcade'),
                ],
            ],
            [
                'slug' => 'noir-et-blanc',
                'title' => 'label.gallery_sample_category_monochrome',
                'medias' => [
                    $this->media('quai-desert', 'quay'),
                    $this->media('mains-de-potier', 'potter'),
                    $this->media('rue-sous-la-pluie', 'rain'),
                    $this->media('portrait-a-contre-jour', 'backlit'),
                ],
            ],
        ];
    }

    // Site photograph for this media under "gallery/<slug>", read by both consumers so they match, else a rotated placeholder
    /** @param list<string> $images */
    public function photograph(string $slug, array $images, int $index): string
    {
        $declared = $this->placeholderMediaRegistry->getImagesFor('gallery/' . $slug);

        // One media is one photograph: a second declared file has nothing to be, where a product sheet would leaf through it
        return $declared[0] ?? $images[$index % \count($images)];
    }

    /**
     * @return array{slug: string, title: string}
     */
    private function media(string $slug, string $key): array
    {
        return [
            'slug' => $slug,
            'title' => 'label.gallery_sample_media_' . $key,
        ];
    }
}
