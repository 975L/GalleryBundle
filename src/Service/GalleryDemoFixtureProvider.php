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
use c975L\UiBundle\Contract\DemoFixtureLinkerInterface;
use c975L\UiBundle\Contract\DemoFixtureProviderInterface;
use c975L\UiBundle\Registry\PlaceholderMediaRegistry;
use c975L\UiBundle\Service\DemoFixtureMediaCopier;
use c975L\UiBundle\Service\DemoFixtureTranslator;
use Symfony\Contracts\Translation\TranslatorInterface;

// The gallery a demo site is seeded with, from the very data the block showcase renders (see GallerySampleCatalog) - persisted here, where the showcase only ever builds arrays
class GalleryDemoFixtureProvider implements DemoFixtureLinkerInterface, DemoFixtureProviderInterface
{
    // The catalogue every sample text is read from, in the language the site is written in and in each of the others
    private const string DOMAIN = 'gallery';

    public function __construct(
        private readonly DemoFixtureTranslator $demoFixtureTranslator,
        private readonly GallerySampleCatalog $catalog,
        private readonly TranslatorInterface $translator,
        private readonly PlaceholderMediaRegistry $placeholderMediaRegistry,
        private readonly DemoFixtureMediaCopier $demoFixtureMediaCopier,
    ) {
    }

    // Removing a category cascades to medias, firing VichUploader's removal and deleting files; only categories are yielded and recorded
    public function getDemoFixtures(): iterable
    {
        $images = $this->placeholderMediaRegistry->getImages();

        // Seeds nothing when there are no photographs, an empty gallery page showing none being pointless
        if ([] === $images) {
            return;
        }

        $index = 0;

        foreach ($this->catalog->getCategories() as $spec) {
            $category = new GalleryCategory();
            $category->setSlug($spec['slug']);
            $category->setTitle($this->trans($spec['title']));
            $category->setUncategorized(false);
            $category->setAutomaticKind(null);

            $mediaPosition = 0;
            foreach ($spec['medias'] as $mediaSpec) {
                $media = $this->media($mediaSpec, $this->catalog->photograph($mediaSpec['slug'], $images, $index++), ++$mediaPosition);
                if (null === $media) {
                    continue;
                }

                $category->addMedia($media);
            }

            // The cover a real category falls back to when none was chosen is a random one of its medias, so naming the first is what a category filled in one go actually shows
            $category->setCoverMedia($category->getMedias()->first() ?: null);

            $this->demoFixtureTranslator->stage($category, GalleryTranslator::OWNER_CATEGORY, self::DOMAIN, ['title' => $spec['title']]);

            yield $category;
        }
    }

    // The very same gallery said in each of the other languages the site declares, its keys being already written there (see DemoFixtureTranslator)
    /** @return iterable<object> */
    public function getLinkedDemoFixtures(): iterable
    {
        return $this->demoFixtureTranslator->translations();
    }

    /**
     * @param array{slug: string, title: string} $spec
     */
    private function media(array $spec, string $image, int $position): ?GalleryMedia
    {
        $file = $this->demoFixtureMediaCopier->copy($image);
        if (null === $file) {
            return null;
        }

        $media = new GalleryMedia();
        // Slug set from the catalog before the flush naming the file after it, a load having emptied the tables first
        $media->setSlug($spec['slug']);
        $media->setTitle($this->trans($spec['title']));
        $media->setCredits($this->trans(GallerySampleCatalog::CREDITS_KEY));
        $media->setPosition($position);
        $media->setFile($file);

        $this->demoFixtureTranslator->stage($media, GalleryTranslator::OWNER_MEDIA, self::DOMAIN, ['title' => $spec['title']]);

        return $media;
    }

    private function trans(string $key): string
    {
        return $this->translator->trans($key, [], self::DOMAIN);
    }
}
