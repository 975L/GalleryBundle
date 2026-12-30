<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Controller;

use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Repository\GalleryCategoryRepository;
use c975L\GalleryBundle\Repository\GalleryMediaRepository;
use c975L\GalleryBundle\Routing\GalleryRoutePrefix;
use c975L\GalleryBundle\Service\GalleryAutomaticProvider;
use c975L\GalleryBundle\Service\GalleryTranslatedLocales;
use c975L\GalleryBundle\Service\GalleryTranslator;
use c975L\UiBundle\Model\Pagination;
use c975L\UiBundle\Service\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

// Public gallery viewer; the first segment is "gallery-route-prefix", checked per request by GalleryRoutePrefix, so renaming it needs no cache clear
class GalleryController extends AbstractController
{
    private const string PREFIX_CONDITION = "service('" . GalleryRoutePrefix::ALIAS . "').matches(params['" . GalleryRoutePrefix::PARAMETER . "'])";

    // Thumbnails served per category page, more appended on scroll, ten rows of the 150px grid on desktop
    public const int MEDIAS_PER_PAGE = 60;

    public function __construct(
        private readonly GalleryAutomaticProvider $automaticProvider,
        private readonly GalleryCategoryRepository $categoryRepository,
        private readonly GalleryMediaRepository $mediaRepository,
        private readonly GalleryTranslatedLocales $translatedLocales,
        private readonly GalleryTranslator $galleryTranslator,
        private readonly LocalizedRouteNegotiator $negotiator,
        private readonly Paginator $paginator,
    ) {
    }

    // The writing language keeps "/gallery", others use "/{_locale}/gallery", which matches nothing while a single language is declared
    #[Route('/{_locale}/{gallery_prefix}', name: 'gallery_index_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%'], methods: ['GET'], condition: self::PREFIX_CONDITION)]
    #[Route('/{gallery_prefix}', name: 'gallery_index', methods: ['GET'], condition: self::PREFIX_CONDITION)]
    public function index(Request $request): Response
    {
        $askedLanguage = $this->negotiator->redirectToAskedLanguage($request, $this->translatedLocales->all(), 'gallery_index');
        if (null !== $askedLanguage) {
            return $this->negotiator->vary($request, $askedLanguage);
        }

        // Automatic galleries are included, written on the first render that misses them, their tile and count coming from GalleryAutomaticProvider
        $categories = $this->automaticProvider->prepare($this->categoryRepository->findAllOrdered());

        // The language being read laid over the galleries' own names, for this render and no longer (see GalleryTranslator::apply)
        $this->galleryTranslator->apply($categories);

        // The breadcrumb counts the categories next to its home label, as it counts the medias next to a category - taken from the list already read, so no query of its own
        return $this->negotiator->vary($request, $this->render('@c975LGallery/gallery/index.html.twig', [
            'categories' => $categories,
            'categoriesCount' => count($categories),
        ]));
    }

    // CATEGORY
    #[Route('/{_locale}/{gallery_prefix}/{category}', name: 'gallery_category_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%'], methods: ['GET'], condition: self::PREFIX_CONDITION)]
    #[Route('/{gallery_prefix}/{category}', name: 'gallery_category', methods: ['GET'], condition: self::PREFIX_CONDITION)]
    public function category(string $category, Request $request): Response
    {
        $slug = $category;
        $category = $this->resolveCategory($category);

        $locales = $this->translatedLocales->all();

        // A localised url answers for every language the site declares: the guard stays as the one place that would refuse one (see GalleryTranslatedLocales)
        if (!$this->negotiator->isTranslated($request, $locales)) {
            throw $this->createNotFoundException();
        }

        $askedLanguage = $this->negotiator->redirectToAskedLanguage($request, $locales, 'gallery_category', ['category' => $slug]);
        if (null !== $askedLanguage) {
            return $this->negotiator->vary($request, $askedLanguage);
        }

        // An automatic gallery is a category like others, rendered by this template and route, only its list being gathered instead of read from a relation
        $this->automaticProvider->hydrate([$category]);

        $page = $this->paginator->getPage($request->query);
        $medias = $this->pageOfMedias($category, $page);

        // A page past the last one redirects permanently to the last page, while the infinite scroll fetch still gets 404 to avoid appending photos twice
        if ($page > $medias->getPageCount()) {
            if ($request->isXmlHttpRequest()) {
                throw $this->createNotFoundException();
            }

            return $this->redirectToPage($request, $medias->getPageCount());
        }

        // The gallery and the photographs this page shows, in the language being read (see GalleryTranslator::apply)
        $this->galleryTranslator->apply([$category]);
        $this->galleryTranslator->apply(iterator_to_array($medias));

        // The breadcrumb's home link carries the same count as on the index, counted here rather than listed, the page having no use for the categories themselves
        return $this->negotiator->vary($request, $this->render('@c975LGallery/gallery/category.html.twig', [
            'category' => $category,
            'categoriesCount' => $this->categoryRepository->countVisible(),
            'medias' => $medias,
        ]));
    }

    // The only media page, showing the medium file with highres in a lightbox, reached by slug as it shows in image search results
    #[Route('/{_locale}/{gallery_prefix}/{category}/{slug}', name: 'gallery_media_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%'], methods: ['GET'], condition: self::PREFIX_CONDITION)]
    #[Route('/{gallery_prefix}/{category}/{slug}', name: 'gallery_media', methods: ['GET'], condition: self::PREFIX_CONDITION)]
    public function media(string $category, string $slug, Request $request): Response
    {
        $categorySlug = $category;
        [$category, $media] = $this->resolveCategoryAndMedia($category, $slug);

        $locales = $this->translatedLocales->all();

        // A localised url answers for every language the site declares: the guard stays as the one place that would refuse one (see GalleryTranslatedLocales)
        if (!$this->negotiator->isTranslated($request, $locales)) {
            throw $this->createNotFoundException();
        }

        $askedLanguage = $this->negotiator->redirectToAskedLanguage($request, $locales, 'gallery_media', ['category' => $categorySlug, 'slug' => $slug]);
        if (null !== $askedLanguage) {
            return $this->negotiator->vary($request, $askedLanguage);
        }

        // Gallery the visitor walks through when not the photo's own, given as a parameter so the media keeps a single url
        $browsedFrom = $this->browsedFrom($request);
        $previousNext = $browsedFrom instanceof GalleryCategory ? $this->automaticProvider->findPreviousAndNext($media, $browsedFrom) : null;

        // The photograph and the gallery around it, in the language being read; the print formats follow through the very function the offer block reads them with (see GalleryPrintExtension::getOffers)
        $this->galleryTranslator->apply([$media, $category]);

        return $this->negotiator->vary($request, $this->render('@c975LGallery/gallery/media.html.twig', [
            'category' => $category,
            // Null again when the media has since left the gallery it was opened from: the page is then browsed as its own category's, which is where it will still be tomorrow
            'browsedFrom' => null === $previousNext ? null : $browsedFrom,
            'categoriesCount' => $this->categoryRepository->countVisible(),
            'media' => $media,
            'previousNext' => $previousNext ?? $this->mediaRepository->findPreviousAndNext($media),
        ]));
    }

    // One page of the grid the visitor scrolls through (see category.html.twig): an ordinary gallery reads it in SQL, its count already summarized, where an automatic one's gathered list is cut in memory
    /** @return Pagination<GalleryMedia> */
    private function pageOfMedias(GalleryCategory $category, int $page): Pagination
    {
        $total = $category->isAutomatic() ? null : $category->getMediasCount();

        // A page past the last one reads nothing, only its total: the caller redirects it, and a huge "?p=" never reaches the offset
        if (null !== $total && $page > max(1, (int) ceil($total / self::MEDIAS_PER_PAGE))) {
            return $this->paginator->paginateSlice([], $page, self::MEDIAS_PER_PAGE, $total);
        }

        return null === $total
            ? $this->paginator->paginate($this->automaticProvider->getMedias($category), $page, self::MEDIAS_PER_PAGE)
            : $this->paginator->paginateSlice($this->mediaRepository->findVisiblePage($category, ($page - 1) * self::MEDIAS_PER_PAGE, self::MEDIAS_PER_PAGE), $page, self::MEDIAS_PER_PAGE, $total);
    }

    // The same url at another page, its other query parameters kept, the first page without any "?p=" so it lands on the canonical url
    private function redirectToPage(Request $request, int $page): RedirectResponse
    {
        $query = $request->query->all();
        unset($query[Paginator::PAGE_PARAMETER]);
        if ($page > 1) {
            $query[Paginator::PAGE_PARAMETER] = $page;
        }
        $queryString = http_build_query($query);

        return $this->redirect($request->getSchemeAndHttpHost() . $request->getBaseUrl() . $request->getPathInfo() . ('' !== $queryString ? '?' . $queryString : ''), Response::HTTP_MOVED_PERMANENTLY);
    }

    // The gallery named by the "from" parameter, and only when it is the automatic one: every other category holds its medias, so browsing one of them is already what the url says
    private function browsedFrom(Request $request): ?GalleryCategory
    {
        $slug = $request->query->getString('from');
        if ('' === $slug) {
            return null;
        }

        $category = $this->categoryRepository->findOneBySlug($slug);
        if (!$category instanceof GalleryCategory || !$category->isAutomatic() || $category->isDeleted() || $category->isHidden()) {
            return null;
        }

        // The breadcrumb prints what it holds, which it only has once handed the list it shows
        $this->automaticProvider->hydrate([$category]);

        return $category;
    }

    // A trashed category answers 410 while restorable, a hidden one 404 as hiding is reversible, and its medias answer 404 with it
    private function resolveCategory(string $slug): GalleryCategory
    {
        $category = $this->categoryRepository->findOneBySlug($slug) ?? $this->automaticProvider->findAutomaticBySlug($slug);

        if (null === $category || $category->isHidden()) {
            throw new NotFoundHttpException('Gallery category not found');
        }

        if ($category->isDeleted()) {
            throw new GoneHttpException();
        }

        return $category;
    }

    // Both segments are matched at once, the slug being unique only within its category, which also blocks browsing a media under any category slug
    private function resolveCategoryAndMedia(string $categorySlug, string $slug): array
    {
        $category = $this->resolveCategory($categorySlug);
        $media = $this->mediaRepository->findOneBySlugInCategory($category, $slug);

        // A hidden media answers 404, not 410, which would tell crawlers it is gone for good while hiding is reversible
        if (!$media instanceof GalleryMedia || $media->isHidden()) {
            throw new NotFoundHttpException('Gallery media not found');
        }

        if ($media->isDeleted()) {
            throw new GoneHttpException();
        }

        return [$category, $media];
    }
}
