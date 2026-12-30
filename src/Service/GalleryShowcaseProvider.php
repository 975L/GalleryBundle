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
use c975L\GalleryBundle\Routing\GalleryRoutePrefix;
use c975L\UiBundle\Contract\GalleryShowcaseProviderInterface;
use c975L\UiBundle\Registry\PlaceholderMediaRegistry;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

// Renders both block kinds in the showcase directly against the components, bypassing their database queries
class GalleryShowcaseProvider implements GalleryShowcaseProviderInterface
{
    public function __construct(
        private readonly Environment $twig,
        private readonly TranslatorInterface $translator,
        private readonly PlaceholderMediaRegistry $placeholderMediaRegistry,
        private readonly GallerySampleCatalog $catalog,
        private readonly ConfigServiceInterface $configService,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function getShowcases(): array
    {
        // A media grid with no media in it shows nothing at all, so a site declaring no placeholder image gets no gallery showcase rather than an empty frame
        $images = $this->placeholderMediaRegistry->getImages();
        if ([] === $images) {
            return [];
        }

        return [
            $this->translator->trans('label.gallery_showcase_categories', [], 'gallery') => [
                'description' => $this->translator->trans('label.gallery_showcase_categories_description', [], 'gallery'),
                'kind' => 'gallery_categories',
                'variants' => ['' => $this->categoriesVariant($images)],
            ],
            $this->translator->trans('label.gallery_showcase_medias', [], 'gallery') => [
                'description' => $this->translator->trans('label.gallery_showcase_medias_description', [], 'gallery'),
                'kind' => 'gallery_medias',
                'variants' => ['' => $this->mediasVariant($images)],
            ],
        ];
    }

    // Stand-ins are plain arrays, as a placeholder image has no thumbnail sibling a real media would derive
    private function categoriesVariant(array $images): string
    {
        $categories = [];
        foreach (array_slice($this->catalog->getCategories(), 0, 3) as $index => $spec) {
            $cover = $spec['medias'][0];
            $categories[] = $this->category($spec, [$this->media($cover, $this->catalog->photograph($cover['slug'], $images, $index), $spec['slug'])]);
        }

        return $this->twig->render('@c975LGallery/components/Gallery/Categories.html.twig', [
            'categories' => $categories,
        ]);
    }

    private function mediasVariant(array $images): string
    {
        $spec = $this->catalog->getCategories()[0];

        $medias = [];
        foreach (array_slice($spec['medias'], 0, 4) as $index => $mediaSpec) {
            $medias[] = $this->media($mediaSpec, $this->catalog->photograph($mediaSpec['slug'], $images, $index), $spec['slug']);
        }

        // Each media names the category filing it, the way a real one does - Medias.html.twig hands that one, not the grid's own, to the Media component building the photo's url
        $category = $this->category($spec, $medias);
        $medias = array_map(static fn (array $media): array => $media + ['category' => $category], $medias);

        return $this->twig->render('@c975LGallery/components/Gallery/Medias.html.twig', [
            'category' => $category,
            'medias' => $medias,
            'displayTitle' => true,
        ]);
    }

    // All keys the category components read, the cover being the first media and "automatic" false
    /**
     * @param array{slug: string, title: string, medias: list<array{slug: string, title: string}>} $spec
     * @param list<array<string, mixed>>                                                           $medias
     *
     * @return array<string, mixed>
     */
    private function category(array $spec, array $medias): array
    {
        return [
            'slug' => $spec['slug'],
            'title' => $this->translator->trans($spec['title'], [], 'gallery'),
            'coverOrRandomMedia' => $medias[0] ?? null,
            'mediasCount' => count($medias),
            'automatic' => false,
            'url' => $this->url('gallery_category', ['category' => $spec['slug']]),
        ];
    }

    /**
     * @param array{slug: string, title: string} $spec
     *
     * @return array<string, mixed>
     */
    private function media(array $spec, string $image, string $categorySlug): array
    {
        return [
            'slug' => $spec['slug'],
            'title' => $this->translator->trans($spec['title'], [], 'gallery'),
            // The placeholder image stands in for the thumbnail a real media derives from its stored file - the grids read that one alone, whichever way they frame it (see Media.html.twig)
            'thumbnailFilename' => $image,
            'video' => false,
            'url' => $this->url('gallery_media', ['category' => $categorySlug, 'slug' => $spec['slug']]),
        ];
    }

    // Stand-in link to "ui-showcase-demo-url", empty if unset, with the default prefix and no generator base url
    /** @param array<string, string> $parameters */
    private function url(string $route, array $parameters): string
    {
        $demo = rtrim((string) $this->configService->get('ui-showcase-demo-url'), '/');
        if ('' === $demo) {
            return '';
        }

        $path = $this->urlGenerator->generate($route, $parameters + [GalleryRoutePrefix::PARAMETER => GalleryRoutePrefix::DEFAULT]);
        $baseUrl = $this->urlGenerator->getContext()->getBaseUrl();

        return $demo . ('' !== $baseUrl && str_starts_with($path, $baseUrl . '/') ? substr($path, \strlen($baseUrl)) : $path);
    }
}
