<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Management;

use c975L\ConfigBundle\Controller\Management\ConfigCrudController;
use c975L\ConfigBundle\Management\AbstractGuidedProjectProvider;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\GalleryBundle\Controller\Management\GalleryCategoryCrudController;
use c975L\GalleryBundle\Controller\Management\GalleryMediaCrudController;
use c975L\GalleryBundle\Controller\Management\GalleryPrintFormatCrudController;
use c975L\GalleryBundle\Controller\Management\GalleryPrintOrderCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// This bundle's guided projects, running the 5000 block GuidedProjectProviderInterface reserves them - the same docblock stating every other bundle's, so a range is read there rather than recopied here. Only the opening step of each carries an url: from there the parcours walks the screen the user has been sent to, highlighting the button or the field they are meant to use next - one they click themselves, which brings the panel back on that very step (see ConfigBundle's assets/js/guided-project.js)
class GalleryGuidedProjectProvider extends AbstractGuidedProjectProvider
{
    protected const string TRANSLATION_DOMAIN = 'gallery';

    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly ConfigServiceInterface $configService,
        #[Autowire(param: 'kernel.bundles')]
        private readonly array $bundles = [],
    ) {
    }

    // Every project this bundle offers, the social one only where SocialBundle is installed
    public function getGuidedProjects(): array
    {
        $projects = [
            $this->galleryCreationProject(),
            $this->mediasArrangementProject(),
            $this->mediasMoveProject(),
            $this->mediaDetailProject(),
            $this->translationProject(),
            $this->trashProject(),
            $this->mediasRecoveryProject(),
            $this->latestGalleryProject(),
            $this->librarySortingProject(),
            // Offered whether or not the sale is open, the catalogue being written and an order rehearsed before the shop opens (see MenuProvider)
            $this->printSetupProject(),
            $this->printOrderProject(),
        ];

        // The order only matters where SocialBundle is there to publish (see GallerySocialContentSource)
        if (isset($this->bundles['c975LSocialBundle'])) {
            $projects[] = $this->socialProject();
        }

        return $projects;
    }

    // A gallery and its first photographs in one go: the creation form carries the whole batch, which is the only screen doing both
    private function galleryCreationProject(): array
    {
        return self::project('gallery_creation', 5010, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl()],
            ['key' => 'new', 'highlight' => '.action-new'],
            ['key' => 'title', 'highlight' => '#GalleryCategory_title'],
            ['key' => 'license', 'highlight' => '#GalleryCategory_license'],
            ['key' => 'files', 'highlight' => '#GalleryCategory_files'],
            ['key' => 'title_root', 'highlight' => '#GalleryCategory_titleRoot'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // What a gallery looks like is decided on its own edit screen, where the order, the cover and the batch edits all save as they go
    private function mediasArrangementProject(): array
    {
        return self::project('gallery_medias_arrangement', 5020, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl()],
            // The gallery that can be filled and not simply the first row: the automatic one carries neither the upload zone nor the handles the next steps point at, and is told apart by the very action it does not offer (see GalleryCategoryCrudController's "uploadMedias")
            ['key' => 'edit', 'highlight' => 'tr:has(.action-uploadMedias) .action-edit'],
            ['key' => 'upload', 'highlight' => '[data-gallery-upload-medias]'],
            ['key' => 'sort', 'highlight' => '[data-gallery-media-sort-handle]'],
            ['key' => 'cover', 'highlight' => '[data-gallery-cover-radio]'],
            ['key' => 'selection', 'highlight' => '[data-gallery-media-selection-target="toggle"]'],
            ['key' => 'done'],
        ]);
    }

    // A gallery filled too fast is sorted out afterwards: the selection leaves for another gallery with its files, and the toolbar carrying it only shows once a second gallery exists to receive them
    private function mediasMoveProject(): array
    {
        return self::project('gallery_medias_move', 5025, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl()],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'select', 'highlight' => '[data-gallery-media-selection-target="toggle"]'],
            // The group is the only stable hook the toolbar offers, its controls being reached from it (see gallery_category_edit.html.twig)
            ['key' => 'target', 'highlight' => '[data-gallery-move-medias] select'],
            // Named rather than taken as "the input of the group", which the box naming a gallery created on the spot now comes before
            ['key' => 'title_root', 'highlight' => '[data-gallery-move-medias] input[name="titleRoot"]'],
            ['key' => 'move', 'highlight' => '[data-gallery-move-medias] button'],
            ['key' => 'done'],
        ]);
    }

    // A media has one screen of its own, reached from the gallery holding it - it is where a caption is written and where a video is attached
    private function mediaDetailProject(): array
    {
        return self::project('gallery_media_detail', 5030, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl()],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'thumbnail', 'highlight' => '.management-media-grid__item'],
            // The second way a media changes gallery, the selection of the categories screen being the first (see gallery-medias-move above and GalleryMediaCrudController::updateEntity)
            ['key' => 'category', 'highlight' => '#GalleryMedia_category'],
            ['key' => 'title', 'highlight' => '#GalleryMedia_title'],
            ['key' => 'credits', 'highlight' => '#GalleryMedia_credits'],
            ['key' => 'video', 'highlight' => '#GalleryMedia_externalUrl'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // A gallery is translated once it is composed: the parcours opens its first language screen from the list, the tabs moving between the others - a photograph being translated from its own screen the same way (see ContentLocaleCrudTrait)
    private function translationProject(): array
    {
        return self::project('gallery_translation', 5035, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl()],
            // Shown only where the site declares more than one language, like the tabs it leads to (see ContentLocaleCrudTrait::translateAction())
            ['key' => 'action', 'highlight' => '.action-translate'],
            // Drawn by ConfigBundle's own tab strip, which is what carries the "?contenu=xx" the language screens are read at
            ['key' => 'locale', 'highlight' => '[data-content-locales]'],
            ['key' => 'title', 'highlight' => '#GalleryCategory_title'],
            // A plain textarea on a language screen, Donovan under it, where the writing screen hides its own behind Trix (see ContentLocaleCrudTrait::translationFields())
            ['key' => 'summary', 'highlight' => '#GalleryCategory_summarySocialNetwork'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // Nothing is lost in one click any more: a gallery put aside stays whole, and the way back is on the same screen - the parcours stops before the permanent deletion, which is held one role higher and would highlight a button an editor never sees
    private function trashProject(): array
    {
        return self::project('gallery_trash', 5040, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl()],
            ['key' => 'delete', 'highlight' => '.action-delete'],
            ['key' => 'switch', 'highlight' => '.action-trash'],
            ['key' => 'restore', 'highlight' => '.action-restore'],
            ['key' => 'done'],
        ]);
    }

    // The files themselves come back out of the site, as one archive - the photos' own trash is told rather than walked, its way in only showing once something has been put there
    private function mediasRecoveryProject(): array
    {
        return self::project('gallery_medias_recovery', 5050, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl()],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'select', 'highlight' => '[data-gallery-media-selection-target="toggle"]'],
            ['key' => 'download', 'highlight' => '[data-gallery-download-medias]'],
            ['key' => 'trash'],
        ]);
    }

    // The one gallery holding no photo of its own: it is arranged by nobody, so the arrangement parcours stays away from it and this one says what it is instead
    private function latestGalleryProject(): array
    {
        return self::project('gallery_latest', 5060, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl()],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'days', 'highlight' => '.management-media-grid'],
            ['key' => 'selection', 'highlight' => '[data-gallery-media-selection-target="toggle"]'],
            ['key' => 'done'],
        ]);
    }

    // Sorting a library is not composing a gallery: what is asked here is asked of every photograph at once, which is the one thing a gallery's own screen cannot answer (see GalleryMediaCrudController)
    private function librarySortingProject(): array
    {
        return self::project('gallery_library_sorting', 5065, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->mediaIndexUrl()],
            // The first thumbnail of the sheet, which is also what the last step opens
            ['key' => 'badges', 'highlight' => '.management-media-grid__item'],
            ['key' => 'filters', 'highlight' => '.action-filters-button'],
            ['key' => 'search', 'highlight' => '.form-action-search'],
            ['key' => 'done'],
        ]);
    }

    // The only parcours not opening on the galleries: what is for sale is decided on the formats screen, and a photograph is only ticked "printable" once a format exists to sell it in
    private function printSetupProject(): array
    {
        return self::project('gallery_print_setup', 5070, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->printFormatIndexUrl()],
            // Only there where the lab publishes its range (see GalleryPrintFormatCrudController::configureActions); the step reads as well without it, telling a shop printing by hand to write its formats itself
            ['key' => 'import', 'highlight' => '.action-importPrintCatalogue'],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'price', 'highlight' => '#GalleryPrintFormat_price'],
            ['key' => 'weight', 'highlight' => '#GalleryPrintFormat_weight'],
            ['key' => 'published', 'highlight' => '#GalleryPrintFormat_published'],
            ['key' => 'done'],
        ]);
    }

    // What an admin actually does with an order, the rest being written by the checkout and by the lab: the screen offers neither creation nor edition (see GalleryPrintOrderCrudController::configureActions), so the parcours walks the two actions carried by a row
    private function printOrderProject(): array
    {
        return self::project('gallery_print_order', 5075, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->printOrderIndexUrl()],
            ['key' => 'detail', 'highlight' => '.action-detail'],
            // Only there on an order holding a numbered copy (see GalleryPrintOrderCrudController::configureActions); the step reads as well without it, an open edition having nothing to certify
            ['key' => 'certificates', 'highlight' => '.action-printCertificates'],
            // Only there on an order waiting for a human, an order on its way to the lab needing nothing
            ['key' => 'release', 'highlight' => '.action-releaseToLab'],
            ['key' => 'done'],
        ]);
    }

    // The one parcours opening on ConfigBundle's screen: what the gallery hands SocialBundle is a single setting, the publication itself being SocialBundle's to walk
    private function socialProject(): array
    {
        // The bar ConfigCrudController sets on its own index and edit
        return self::project('gallery_social', 5080, (string) $this->configService->get('site-role-admin'), [
            // Straight onto the entry: the "gallery" group, searched down to its one row
            [
                'key' => 'open',
                'url' => $this->adminUrlGenerator
                    ->unsetAll()
                    ->setController(ConfigCrudController::class)
                    ->setAction(Action::INDEX)
                    ->set('group', 'gallery')
                    ->set('query', 'gallery-social-order')
                    ->generateUrl(),
            ],
            ['key' => 'entry', 'highlight' => '.action-edit'],
            ['key' => 'value', 'highlight' => '#Config_value'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // The role every gallery management screen sits behind, the same ConfigBundle entry its controllers read (see GalleryCategoryCrudController) - a parcours walking screens the user can't open reads as a broken one
    private function roleNeeded(): string
    {
        return (string) $this->configService->get('site-role-editor');
    }

    // Every project about a gallery opens on the categories, the sidebar entry a gallery is composed from (see MenuProvider)
    private function indexUrl(): string
    {
        return $this->crudIndexUrl(GalleryCategoryCrudController::class);
    }

    // The contact sheet of the whole library, the one screen reading across the galleries - carrying no category, which is what tells it apart from a gallery's own listing (see GalleryMediaCrudController::index)
    private function mediaIndexUrl(): string
    {
        return $this->crudIndexUrl(GalleryMediaCrudController::class);
    }

    // Where the print parcours opens instead: the formats are what a shop writes first, an order screen having nothing to show until something has been sold
    private function printFormatIndexUrl(): string
    {
        return $this->crudIndexUrl(GalleryPrintFormatCrudController::class);
    }

    // Where the order parcours opens: the orders a sale has written
    private function printOrderIndexUrl(): string
    {
        return $this->crudIndexUrl(GalleryPrintOrderCrudController::class);
    }

    // The index of a back-office screen, every other parameter of the current url dropped
    private function crudIndexUrl(string $controller): string
    {
        return $this->adminUrlGenerator
            ->unsetAll()
            ->setController($controller)
            ->setAction(Action::INDEX)
            ->generateUrl();
    }
}
