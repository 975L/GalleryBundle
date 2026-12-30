<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Controller\Management;

use c975L\ConfigBundle\Controller\Management\Trait\TrashBatchDeleteTrait;
use c975L\ConfigBundle\Management\ContentLocaleScreen;
use c975L\ConfigBundle\Management\EasyAdminActionHelper;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\Export\ContentExporter;
use c975L\GalleryBundle\Controller\Management\Trait\ContentLocaleCrudTrait;
use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Field\GalleryDataField;
use c975L\GalleryBundle\Management\GalleryBlockOwnerResolver;
use c975L\GalleryBundle\Management\GalleryExportProvider;
use c975L\GalleryBundle\Management\GalleryImportProvider;
use c975L\GalleryBundle\Model\GalleryLicense;
use c975L\GalleryBundle\Model\GalleryMediaBatch;
use c975L\GalleryBundle\Repository\GalleryCategoryRepository;
use c975L\GalleryBundle\Repository\GalleryMediaRepository;
use c975L\GalleryBundle\Service\GalleryAutomaticProvider;
use c975L\GalleryBundle\Service\GalleryCategoryUrls;
use c975L\GalleryBundle\Service\GalleryCustomizationRegistry;
use c975L\GalleryBundle\Service\GalleryLatestProvider;
use c975L\GalleryBundle\Service\GalleryMediaArchiver;
use c975L\GalleryBundle\Service\GalleryMediaFactory;
use c975L\GalleryBundle\Service\GalleryMediaLikeCounter;
use c975L\GalleryBundle\Service\GalleryMediaMover;
use c975L\GalleryBundle\Service\GalleryTranslator;
use c975L\GalleryBundle\Service\GalleryTrash;
use c975L\GalleryBundle\Service\GalleryUrlRedirector;
use c975L\GalleryBundle\Service\UploadLimits;
use c975L\UiBundle\Contract\VichWatermarkableInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Form\BlockType;
use c975L\UiBundle\Form\TrixEditorType;
use c975L\UiBundle\Form\Util\CollectionReconciler;
use c975L\UiBundle\Model\QrCodeOptions;
use c975L\UiBundle\Service\BlockMoveRowAttrBuilder;
use c975L\UiBundle\Service\QrCodeGenerator;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\BatchActionDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

// First EasyAdmin menu entry of the gallery, mounted on /gallery as a site's galleries are its categories, listing categories only
#[AdminRoute(path: '/gallery', name: 'gallery')]
class GalleryCategoryCrudController extends AbstractCrudController
{
    use ContentLocaleCrudTrait;
    use TrashBatchDeleteTrait;

    // Token ids the edit template renders in its selection form, one per action since an html form holds a single "_token"
    public const DELETE_MEDIAS_CSRF_TOKEN = 'gallery_media_delete_selection';
    public const EDIT_MEDIAS_CSRF_TOKEN = 'gallery_media_edit_selection';
    public const MEDIAS_LAYOUT_CSRF_TOKEN = 'gallery_medias_layout';

    // Both trash actions are GET requests, so the token travels in the row button url, a confirmation modal not preventing a forged request
    public const RESTORE_CSRF_TOKEN = 'gallery_category_restore';
    public const DELETE_PERMANENTLY_CSRF_TOKEN = 'gallery_category_delete_permanently';

    // The fields editMedias() applies to a whole selection at once, each named by the button posting it
    public const EDITABLE_FIELDS = ['credits', 'rightsReserved', 'hidden', 'printable'];

    // The value the "new gallery" entry of the move select carries, told apart from an id by not being one (see moveTarget)
    public const MOVE_TARGET_NEW = 'new';

    public function __construct(
        private readonly AdminContextProviderInterface $adminContextProvider,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly BlockMoveRowAttrBuilder $blockMoveRowAttrBuilder,
        private readonly ConfigServiceInterface $configService,
        private readonly ContentExporter $contentExporter,
        private readonly ContentLocaleScreen $contentLocaleScreen,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly GalleryAutomaticProvider $automaticProvider,
        private readonly GalleryCategoryRepository $galleryCategoryRepository,
        private readonly GalleryCategoryUrls $categoryUrls,
        private readonly GalleryCustomizationRegistry $customizationRegistry,
        private readonly GalleryExportProvider $galleryExportProvider,
        private readonly GalleryLatestProvider $latestProvider,
        private readonly GalleryMediaArchiver $galleryMediaArchiver,
        private readonly GalleryMediaFactory $galleryMediaFactory,
        private readonly GalleryMediaLikeCounter $likeCounter,
        private readonly GalleryMediaMover $galleryMediaMover,
        private readonly GalleryMediaRepository $galleryMediaRepository,
        private readonly GalleryTranslator $galleryTranslator,
        private readonly GalleryUrlRedirector $urlRedirector,
        private readonly GalleryTrash $galleryTrash,
        private readonly RequestStack $requestStack,
        private readonly TranslatorInterface $translator,
        private readonly UploadLimits $uploadLimits,
    ) {
    }

    // Whether the index shows the trash, read from the query string with the same switch as SiteBundle's PageCrudController
    private function isTrash(): bool
    {
        return (bool) $this->requestStack->getCurrentRequest()?->query->get('trash');
    }

    // The medias' trash on a category's edit screen, under its own parameter so it does not strip the index of its actions
    private function isMediasTrash(): bool
    {
        return (bool) $this->requestStack->getCurrentRequest()?->query->get('mediasTrash');
    }

    public static function getEntityFqcn(): string
    {
        return GalleryCategory::class;
    }

    // Role guarding every gallery management screen, a ConfigBundle entry so the site decides who edits, also used by the public edit button
    private function roleNeeded(): string
    {
        return (string) $this->configService->get('site-role-editor');
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular(t('label.gallery_category', [], 'gallery'))
            ->setEntityLabelInPlural(t('label.gallery_categories', [], 'gallery'))
            // The trash is the same screen as the galleries, and says which of the two is shown rather than printing "Galleries" over both
            ->setPageTitle(Crud::PAGE_INDEX, t($this->isTrash() ? 'action.trash' : 'label.gallery_categories', [], 'gallery'))
            ->setEntityPermission($this->roleNeeded())
            // The order the site itself lists them in (see GalleryCategoryRepository::findAllOrdered), so a gallery is looked for here where it is found there
            ->setDefaultSort(['title' => 'ASC'])
            // The row actions are icon-only (see configureActions), so they cost less width side by side than the dropdown they'd otherwise be folded into
            ->showEntityActionsInlined()
            ->overrideTemplate('crud/index', '@c975LGallery/management/gallery_category_index.html.twig')
            ->overrideTemplate('crud/edit', '@c975LGallery/management/gallery_category_edit.html.twig')
            ->overrideTemplate('crud/new', '@c975LGallery/management/gallery_category_new.html.twig')
        ;
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        // Same "export selection" as SiteBundle's PageCrudController::exportSelection() - see that method's own comment for why
        $actions->add(Crud::PAGE_INDEX, Action::new('exportSelection', t('action.export_selection', [], 'gallery'), 'fa fa-file-export')
            ->createAsBatchAction()
            ->linkToCrudAction('exportSelection'));
        $actions->setPermission('exportSelection', $this->roleNeeded());

        // Medias are only added from their category, so this link carries it; never offered on the automatic gallery, which holds no medias
        $uploadMediasAction = Action::new('uploadMedias', t('label.gallery_upload_medias', [], 'gallery'), 'fas fa-upload')
            ->linkToUrl(fn (GalleryCategory $category): string => $this->uploadMediasUrl($category))
            ->displayIf(static fn (GalleryCategory $category): bool => !$category->isAutomatic());
        $actions->add(Crud::PAGE_INDEX, EasyAdminActionHelper::toIconOnly(
            $uploadMediasAction,
            $this->translator->trans('label.gallery_upload_medias', [], 'gallery'),
        ));
        $actions->setPermission('uploadMedias', $this->roleNeeded());

        // Opens the category on the public site in a new tab, with no preview since a category is online as soon as it exists
        $viewOnSiteAction = Action::new('viewOnSite', t('action.view_on_site', [], 'gallery'), 'fa fa-external-link-alt')
            ->linkToUrl(fn (GalleryCategory $category): string => $this->generateUrl('gallery_category', ['category' => $category->getSlug()]))
            ->setHtmlAttributes(['target' => '_blank']);
        $actions->setPermission('viewOnSite', $this->roleNeeded());

        // Lets the admin back out of a create/edit without saving - mirrors EasyAdmin's own built-in actions (linkToCrudAction targeting INDEX, same as Action::INDEX itself)
        $cancelAction = Action::new('cancel', $this->translator->trans('action.cancel', [], 'EasyAdminBundle'), 'fa fa-times')
            ->linkToCrudAction(Action::INDEX);

        // In the trash, upload and view actions give way to restore and delete, while "exportSelection" stays to keep or move a category before deletion
        if ($this->isTrash()) {
            $actions
                ->add(Crud::PAGE_INDEX, $this->restoreAction())
                ->add(Crud::PAGE_INDEX, $this->deletePermanentlyAction())
                ->setPermission('restore', $this->roleNeeded())
                // The only irreversible action of the screen, held one role higher than the rest of the gallery - same split as SiteBundle's own deletePermanently()
                ->setPermission('deletePermanently', (string) $this->configService->get('site-role-admin'))
                // Batch delete removes trashed items for good, so admin only; DELETE stays enabled since disabling it would also remove the batch action
                ->setPermission(Action::BATCH_DELETE, (string) $this->configService->get('site-role-admin'))
                ->disable(Action::NEW, 'uploadMedias', 'viewOnSite')
            ;
        }

        // EasyAdmin's own Edit as an icon on the list, its label kept as the title
        EasyAdminActionHelper::iconOnlyDefaults($actions, $this->translator, [Action::EDIT]);

        $actions
            ->add(Crud::PAGE_INDEX, $this->trashAction())
            ->add(Crud::PAGE_INDEX, $viewOnSiteAction)
            ->add(Crud::PAGE_EDIT, $viewOnSiteAction)
            // The language screen, opened straight from the list (see ContentLocaleCrudTrait::translateAction())
            ->add(Crud::PAGE_INDEX, $this->translateAction())
            ->add(Crud::PAGE_NEW, $cancelAction)
            ->add(Crud::PAGE_EDIT, $cancelAction)
            // A gallery is also deletable from its own screen, its medias and heading blocks going with it through the cascade
            ->add(Crud::PAGE_EDIT, Action::DELETE)
            ->update(Crud::PAGE_EDIT, Action::DELETE, fn (Action $action) => $action
                // "delete" now only moves the category to the trash, so it says so - and the confirmation says what survives, which is everything
                ->setLabel(t('action.move_to_trash', [], 'config'))
                ->setIcon('fa fa-trash-alt')
                ->displayIf(static fn (GalleryCategory $category): bool => !$category->isUncategorized() && !$category->isDeleted()))
            ->setPermission(Action::INDEX, $this->roleNeeded())
            ->setPermission(Action::NEW, $this->roleNeeded())
            ->setPermission(Action::EDIT, $this->roleNeeded())
            ->setPermission(Action::DELETE, $this->roleNeeded())
            ->update(Crud::PAGE_INDEX, 'viewOnSite', fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action,
                $this->translator->trans('action.view_on_site', [], 'gallery'),
            ))
            // "Non classé" must always exist as the upload fallback, and a trashed category is removed by "Delete permanently" instead
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action
                    ->setLabel(t('action.move_to_trash', [], 'config'))
                    ->setIcon('fa fa-trash-alt')
                    ->displayIf(static fn (GalleryCategory $category): bool => !$category->isUncategorized() && !$category->isDeleted()),
                $this->translator->trans('action.move_to_trash', [], 'config'),
            ))
            // Detail adds no information beyond what edit already shows
            ->disable(Action::DETAIL)
        ;

        // Batch delete trashes from the galleries and removes for good from the trash, so each is worded accordingly and the trash posts "trash=1"
        return EasyAdminActionHelper::trashBatchDelete($actions, $this->isTrash(), $this->adminUrlGenerator);
    }

    // Toggles between "go to trash" and "back to galleries", depending on where we currently are - one button rather than two, the screen it leads to being the one you are not on
    private function trashAction(): Action
    {
        $action = $this->isTrash()
            ? Action::new('trash', t('label.gallery_categories', [], 'gallery'), 'fa fa-images')
                ->linkToUrl(fn (): string => $this->adminUrlGenerator
                    ->setController(self::class)
                    ->setAction(Action::INDEX)
                    ->unset('trash')
                    ->generateUrl())
            : Action::new('trash', t('action.trash', [], 'gallery'), 'fa fa-trash-alt')
                ->linkToUrl(fn (): string => $this->adminUrlGenerator
                    ->setController(self::class)
                    ->setAction(Action::INDEX)
                    ->set('trash', 1)
                    ->generateUrl());

        return $action
            ->createAsGlobalAction();
    }

    // Restores a trashed category, medias and files never having moved, through a built url so the checked csrf token travels with it
    private function restoreAction(): Action
    {
        return EasyAdminActionHelper::toIconOnly(
            Action::new('restore', t('action.restore', [], 'gallery'), 'fa fa-trash-restore')
                ->linkToUrl(fn (GalleryCategory $category): string => $this->trashActionUrl('restore', $category, self::RESTORE_CSRF_TOKEN)),
            $this->translator->trans('action.restore', [], 'gallery'),
        );
    }

    // A confirmation naming the row it acts on, EasyAdmin handing the closure that row - one saved without a title is named by its id
    private static function titledConfirmation(string $key): \Closure
    {
        return static function (GalleryCategory $category) use ($key): TranslatableMessage {
            $title = (string) $category->getTitle();

            return t($key, ['%title%' => '' !== $title ? $title : '#' . $category->getId()], 'gallery');
        };
    }

    // The one action that actually deletes - only shown once already in the trash, so it always takes two deliberate steps to lose a gallery
    private function deletePermanentlyAction(): Action
    {
        return EasyAdminActionHelper::toIconOnly(
            Action::new('deletePermanently', t('action.delete_permanently', [], 'config'), 'fa fa-trash')
                ->linkToUrl(fn (GalleryCategory $category): string => $this->trashActionUrl('deletePermanently', $category, self::DELETE_PERMANENTLY_CSRF_TOKEN))
                ->askConfirmation(self::titledConfirmation('confirm.delete_permanently')),
            $this->translator->trans('action.delete_permanently', [], 'config'),
        );
    }

    // The url of a trash row button, its csrf token in the query string - the action is a GET, which an <img> on a third-party page would otherwise fire on a logged-in admin
    private function trashActionUrl(string $action, GalleryCategory $category, string $tokenId): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction($action)
            ->setEntityId($category->getId())
            ->set('trash', 1)
            ->set('token', $this->csrfTokenManager->getToken($tokenId)->getValue())
            ->generateUrl();
    }

    // The trash listing both actions come back to, whether they ran or were refused
    private function trashIndexUrl(): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->set('trash', 1)
            ->generateUrl();
    }

    // Only lists categories that are not in the trash, or only those that are when viewing it
    #[\Override]
    public function createIndexQueryBuilder(
        SearchDto $searchDto,
        EntityDto $entityDto,
        FieldCollection $fields,
        FilterCollection $filters,
    ): QueryBuilder {
        // Automatic galleries are written before the listing reads its rows, so admins find them without creating them
        $this->automaticProvider->ensureCategories();

        return parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters)
            ->andWhere('entity.isDeleted = :isDeleted')
            ->setParameter('isDeleted', $this->isTrash())
        ;
    }

    // Flags only the category as trashed, medias untouched so restore is exact and no cascade removes files; from the trash, batch delete is definitive
    #[\Override]
    public function deleteEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof GalleryCategory) {
            // "Non classé" is the upload fallback and stays on the site whatever reaches it, the admin being told why
            if ($entityInstance->isUncategorized()) {
                $this->addFlash('warning', $this->translator->trans('flash.gallery_category_uncategorized_kept', [], 'gallery'));

                return;
            }

            // The screen says which deletion was asked, the category flag only guarding against a stale view such as a batch posted twice
            if ($this->isTrash()) {
                if (!$entityInstance->isDeleted()) {
                    return;
                }

                // From the trash, at the admin role like its row button - TrashBatchDeleteTrait checked it before the first row and says once what went, this holds EasyAdmin's single delete to the same bar
                $this->denyAccessUnlessGranted((string) $this->configService->get('site-role-admin'));
                $this->galleryTrash->purgeCategory($entityManager, $entityInstance);

                return;
            }

            $this->galleryTrash->trashCategory($entityManager, $entityInstance);

            return;
        }

        parent::deleteEntity($entityManager, $entityInstance);
    }

    // Restores a category out of the trash - nothing to put back, nothing having been taken away
    #[AdminRoute('/{entityId}/restore')]
    public function restore(AdminContext $context, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted($this->roleNeeded());

        if (!$this->isCsrfTokenValid(self::RESTORE_CSRF_TOKEN, $request->query->getString('token'))) {
            return $this->redirect($this->trashIndexUrl());
        }

        // Same release persistEntity() lifts for a category created under a freed slug (see GalleryTrash::restoreCategory)
        $this->galleryTrash->restoreCategory($entityManager, $context->getEntity()->getInstance());

        $this->addFlash('success', $this->translator->trans('flash.gallery_category_restored', [], 'gallery'));

        return $this->redirect($this->trashIndexUrl());
    }

    // Removes the category for good, with its medias, its heading blocks and every file of the set - the row button of the trash
    #[AdminRoute('/{entityId}/delete-permanently')]
    public function deletePermanently(AdminContext $context, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted((string) $this->configService->get('site-role-admin'));

        if (!$this->isCsrfTokenValid(self::DELETE_PERMANENTLY_CSRF_TOKEN, $request->query->getString('token'))) {
            return $this->redirect($this->trashIndexUrl());
        }

        // A stale link to a category restored since must not drop it from the site: only one in the trash is removed for good
        $category = $context->getEntity()->getInstance();
        if (!$category->isDeleted()) {
            return $this->redirect($this->trashIndexUrl());
        }

        // "Non classé" is never removed for good, even flagged by an import: every upload falls back on it
        if ($category->isUncategorized()) {
            $this->addFlash('warning', $this->translator->trans('flash.gallery_category_uncategorized_kept', [], 'gallery'));

            return $this->redirect($this->trashIndexUrl());
        }

        $this->galleryTrash->purgeCategory($entityManager, $category);

        $this->addFlash('success', $this->translator->trans('flash.gallery_category_deleted_permanently', [], 'gallery'));

        return $this->redirect($this->trashIndexUrl());
    }

    // The upload screen for a category, reached from the index's row button and from the edit screen's media list alike
    private function uploadMediasUrl(GalleryCategory $category): string
    {
        return $this->generateUrl(
            GalleryMediaUploadController::UPLOAD_ROUTE,
            ['category' => $category->getId()],
        );
    }

    // The creation form carries files, so past post_max_size php drops the request and the screen would redisplay blank without this check
    #[\Override]
    public function new(AdminContext $context): KeyValueStore | Response
    {
        $request = $context->getRequest();

        if ($this->uploadLimits->isTruncatedRequest($request)) {
            $this->addFlash('danger', $this->translator->trans('label.gallery_upload_batch_refused', [], 'gallery'));

            return $this->redirect($request->getUri());
        }

        return parent::new($context);
    }

    #[\Override]
    public function createNewFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->addMediaBatch($this->addSlugNormalizer(parent::createNewFormBuilder($entityDto, $formOptions, $context)));
    }

    // Files picked at creation become the category's medias, saved by cascade and not persisted here, so an invalid form leaves nothing
    private function addMediaBatch(FormBuilderInterface $formBuilder): FormBuilderInterface
    {
        $formBuilder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $category = $event->getData();
            if (!$category instanceof GalleryCategory) {
                return;
            }

            $form = $event->getForm();
            $this->galleryMediaFactory->createFromUploads(
                $category,
                $form->get('files')->getData() ?? [],
                new GalleryMediaBatch(
                    $form->get('titleRoot')->getData(),
                    $form->get('credits')->getData(),
                    (bool) $form->get('rightsReserved')->getData(),
                    (bool) $form->get('keepOriginals')->getData(),
                    (bool) $form->get('watermark')->getData(),
                    $form->get('watermarkPosition')->getData(),
                ),
            );
        });

        return $formBuilder;
    }

    // Normalizes the slug before validation so the unique check sees the stored value, and rebuilds it on rename since EasyAdmin never resyncs a filled slug
    private function addSlugNormalizer(FormBuilderInterface $formBuilder): FormBuilderInterface
    {
        $formBuilder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event): void {
            $data = $event->getData();
            if (!\is_array($data)) {
                return;
            }

            $category = $event->getForm()->getData();
            $title = $data['title'] ?? null;
            if ($category instanceof GalleryCategory && null !== $category->getId() && \is_string($title) && $title !== $category->getTitle()) {
                $data['slug'] = $title;
            }

            if (!\is_string($data['slug'] ?? null)) {
                return;
            }

            $data['slug'] = $this->categoryUrls->slug($data['slug']);
            $event->setData($data);
        });

        return $formBuilder;
    }

    // Removing the last block submits no "blocks" key at all, so it is normalized to [] or Symfony would skip add/remove handling
    #[\Override]
    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        $formBuilder = parent::createEditFormBuilder($entityDto, $formOptions, $context);
        $this->stageContentLocale($formBuilder);

        // A language screen submits the translated texts alone: its title would rebuild the slug, and the blocks it never shows would all be pruned
        if (null !== $this->contentLocale()) {
            return $formBuilder;
        }

        $formBuilder = $this->addSlugNormalizer($formBuilder);

        $formBuilder->addEventListener(FormEvents::PRE_SUBMIT, static function (FormEvent $event): void {
            $data = $event->getData();
            if (!\is_array($data)) {
                return;
            }

            $category = $event->getForm()->getData();
            if ($category instanceof GalleryCategory) {
                CollectionReconciler::pruneRemoved(
                    $category->getBlocks(),
                    $data['blocks'] ?? [],
                    static fn (Block $block) => $category->removeBlock($block)
                );
            }

            if (!isset($data['blocks'])) {
                $data['blocks'] = [];
                $event->setData($data);
            }
        });

        return $formBuilder;
    }

    // A slug freed by deletion still answers 410 before routing, so the redirect rows of the new category and its medias are removed
    #[\Override]
    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof GalleryCategory && \is_string($entityInstance->getSlug())) {
            $this->categoryUrls->release($entityManager, $entityInstance);

            foreach ($entityInstance->getMedias() as $media) {
                if (\is_string($media->getSlug())) {
                    $this->urlRedirector->release($entityManager, $this->generateUrl('gallery_media', [
                        'category' => $entityInstance->getSlug(),
                        'slug' => $media->getSlug(),
                    ]));
                }
            }
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    // A rename moves the public url, so the old one is redirected to the new one, as SiteBundle does for a page
    #[\Override]
    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $originalSlug = $entityManager->getUnitOfWork()->getOriginalEntityData($entityInstance)['slug'] ?? null;

        if ($entityInstance instanceof GalleryCategory && \is_string($originalSlug) && $originalSlug !== $entityInstance->getSlug()) {
            $this->categoryUrls->redirectRename($entityManager, $originalSlug, (string) $entityInstance->getSlug());
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    // The site's own gallery fields, rendered from its declared form type, none if it declares none
    /** @return list<GalleryDataField> */
    private function dataFields(): array
    {
        $formType = $this->customizationRegistry->getCategoryDataFormType();

        if (null === $formType) {
            return [];
        }

        return [
            GalleryDataField::new('data', t('label.data', [], 'gallery'))
                ->setFormType($formType),
        ];
    }

    // The category's fields, gathered from one private method per group, the blocks last
    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        // Same edit screen in another language, only its translatable texts, files, slugs, sizes, prices and credits being shared by all languages
        $contentLocale = Crud::PAGE_EDIT === $pageName ? $this->contentLocale() : null;
        if (null !== $contentLocale) {
            return $this->translationFields($contentLocale);
        }

        $entity = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();

        return [
            ...$this->categoryFields($pageName),
            ...$this->dataFields(),
            ...$this->batchFields(),
            ...$this->batchWatermarkFields(),

            // Editorial heading rendered above the category's grid (see gallery/category.html.twig)
            CollectionField::new('blocks')
                ->setLabel(t('label.blocks', [], 'ui'))
                // CollectionField's own default is "col-md-8 col-xxl-7", which every nesting level of blocks-in-blocks eats into - same reasoning as SiteBundle's PageCrudController
                ->setColumns('col-12')
                ->setEntryType(BlockType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                ->setFormTypeOption('row_attr', $this->blockMoveRowAttrBuilder->build(GalleryBlockOwnerResolver::TYPE_CATEGORY, $entity instanceof GalleryCategory ? $entity->getId() : null))
                ->hideOnIndex(),
        ];
    }

    // The category's own fields, from its id down to its licence
    /** @return list<FieldInterface> */
    private function categoryFields(string $pageName): array
    {
        return [
            IdField::new('id')->onlyOnIndex(),

            // Named after no property, like the count below: EasyAdmin reads a field's property while it builds the rows, before configureResponseParameters() hands each category its summary
            Field::new('thumbnail')
                ->setLabel(t('label.thumbnail', [], 'gallery'))
                ->onlyOnIndex()
                ->setTemplatePath('@c975LGallery/management/_gallery_category_thumbnail.html.twig'),

            // Renaming changes the public url, so "title-confirm" asks before the field can be typed, except on creation where no modal or url exists
            TextField::new('title')
                ->setLabel(t('label.title', [], 'gallery'))
                ->setRequired(true)
                ->setFormTypeOption('attr', Crud::PAGE_NEW === $pageName ? [] : [
                    'data-controller' => 'title-confirm',
                    'data-action' => 'focus->title-confirm#confirm click->title-confirm#confirm',
                    'data-title-confirm-message-value' => $this->translator->trans('confirm.title_change', [], 'gallery'),
                ]),

            // Read at render from getMediasCount(), named after no property or EasyAdmin would load every category's medias, one query each
            Field::new('mediasTotal')
                ->setLabel(t('label.gallery_medias', [], 'gallery'))
                ->setSortable(false)
                ->onlyOnIndex()
                ->setTemplatePath('@c975LGallery/management/_gallery_category_medias_count.html.twig'),

            SlugField::new('slug')
                ->setLabel(t('label.slug', [], 'gallery'))
                ->setTargetFieldName('title')
                ->setRequired(true)
                ->setHelp(t('label.slug_help', [], 'gallery')),

            // TrixEditorType like other rich text fields, since the rephrase button is wired to its widget, labelled from the 'config' domain like pages
            TextareaField::new('summarySocialNetwork')
                ->setLabel(t('label.summary_social_network', [], 'config'))
                ->setHelp(t('label.gallery_summary_social_network_help', [], 'gallery'))
                ->setFormType(TrixEditorType::class)
                ->hideOnIndex(),

            // Kept on the index as an instant switch to mask a gallery, and offered at creation so it can be filled before being shown
            BooleanField::new('hidden')
                ->setLabel(t('label.gallery_category_hidden', [], 'gallery'))
                ->setHelp(t('help.gallery_category_hidden', [], 'gallery')),

            // One licence for the whole gallery rather than one per photograph: a gallery is one author's set more often than not, and a photograph filed elsewhere follows its own gallery wherever it is shown
            ChoiceField::new('license')
                ->setLabel(t('label.gallery_license', [], 'gallery'))
                ->setHelp(t('help.gallery_license', [], 'gallery'))
                ->setTranslatableChoices(array_combine(GalleryLicense::all(), array_map(static fn (string $license) => t(GalleryLicense::label($license), [], 'gallery'), GalleryLicense::all())))
                ->hideOnIndex(),
        ];
    }

    // The batch of files offered at creation time, with what seeds the medias built from them
    /** @return list<FieldInterface> */
    private function batchFields(): array
    {
        return [
            // Unmapped batch of files offered at creation, turned into medias in createNewFormBuilder, as a category has no files of its own
            Field::new('files')
                ->setLabel(t('label.gallery_files', [], 'gallery'))
                ->setHelp($this->translator->trans('label.gallery_batch_files_help', [
                    '%files%' => $this->uploadLimits->getMaxFiles(),
                    '%size%' => $this->uploadLimits->toMegabytes($this->uploadLimits->getMaxFileSize()),
                    '%total%' => $this->uploadLimits->toMegabytes($this->uploadLimits->getMaxBatchSize()),
                ], 'gallery'))
                ->setFormType(FileType::class)
                ->setFormTypeOptions([
                    'mapped' => false,
                    'required' => false,
                    'multiple' => true,
                    // Weighed against the server's ceilings the moment they are picked, the check itself being wired by the template this screen overrides (see gallery_category_new.html.twig)
                    'attr' => [
                        'data-gallery-upload-limits-target' => 'input',
                        'data-action' => 'change->gallery-upload-limits#check',
                    ],
                    'constraints' => [new All([new Image(maxSize: UploadLimits::MAX_FILE_SIZE)])],
                ])
                ->onlyWhenCreating(),

            // Seeds the title of every batch media, numbered from where the category leaves off, as on the upload screen
            Field::new('titleRoot')
                ->setLabel(t('label.gallery_title_root', [], 'gallery'))
                ->setHelp(t('label.gallery_batch_title_root_help', [], 'gallery'))
                ->setFormType(TextType::class)
                ->setFormTypeOptions(['mapped' => false, 'required' => false])
                ->onlyWhenCreating(),

            Field::new('credits')
                ->setLabel(t('label.credits', [], 'gallery'))
                ->setHelp(t('label.gallery_batch_credits_help', [], 'gallery'))
                ->setFormType(TextType::class)
                ->setFormTypeOptions(['mapped' => false, 'required' => false])
                ->onlyWhenCreating(),

            Field::new('rightsReserved')
                ->setLabel(t('label.rights_reserved', [], 'gallery'))
                ->setFormType(CheckboxType::class)
                ->setFormTypeOptions([
                    'mapped' => false,
                    'required' => false,
                    'label_attr' => ['class' => 'checkbox-switch'],
                ])
                ->onlyWhenCreating(),

            Field::new('keepOriginals')
                ->setLabel(t('label.gallery_keep_originals', [], 'gallery'))
                ->setHelp(t('label.gallery_batch_keep_originals_help', [], 'gallery'))
                ->setFormType(CheckboxType::class)
                ->setFormTypeOptions([
                    'mapped' => false,
                    'required' => false,
                    'label_attr' => ['class' => 'checkbox-switch'],
                ])
                ->onlyWhenCreating(),
        ];
    }

    // The watermark pair of the creation batch
    /** @return list<FieldInterface> */
    private function batchWatermarkFields(): array
    {
        return [
            // Same pair as the upload screen's, a category being filled the same way whichever screen does it (see GalleryMediaBatchUploadType)
            Field::new('watermark')
                ->setLabel(t('label.gallery_watermark', [], 'gallery'))
                ->setHelp(t('label.gallery_batch_watermark_help', [], 'gallery'))
                ->setFormType(CheckboxType::class)
                ->setFormTypeOptions([
                    'mapped' => false,
                    'required' => false,
                    'label_attr' => ['class' => 'checkbox-switch'],
                ])
                ->onlyWhenCreating(),

            Field::new('watermarkPosition')
                ->setLabel(t('label.gallery_watermark_position', [], 'gallery'))
                ->setHelp(t('label.gallery_batch_watermark_position_help', [], 'gallery'))
                ->setFormType(ChoiceType::class)
                // Choice labels are translation keys, not t() calls: they are array keys, and an array key can only be a string
                ->setFormTypeOptions([
                    'mapped' => false,
                    'required' => false,
                    // t() so the placeholder carries its domain: "choice_translation_domain" covers only choices, and the key does not exist in EasyAdmin's domain
                    'placeholder' => t('label.gallery_watermark_position_default', [], 'gallery'),
                    'choice_translation_domain' => 'gallery',
                    'choices' => [
                        'label.gallery_watermark_top_left' => VichWatermarkableInterface::POSITION_TOP_LEFT,
                        'label.gallery_watermark_top_right' => VichWatermarkableInterface::POSITION_TOP_RIGHT,
                        'label.gallery_watermark_bottom_right' => VichWatermarkableInterface::POSITION_BOTTOM_RIGHT,
                        'label.gallery_watermark_bottom_left' => VichWatermarkableInterface::POSITION_BOTTOM_LEFT,
                    ],
                ])
                ->onlyWhenCreating(),
        ];
    }

    // Edit urls of the category's medias are built here, carrying the category so saving or deleting returns to this screen
    #[\Override]
    public function configureResponseParameters(KeyValueStore $responseParameters): KeyValueStore
    {
        // The ceilings the creation form's files are weighed against before they are sent, the template having no other way to reach them (see gallery_category_new.html.twig)
        if (Crud::PAGE_NEW === $responseParameters->get('pageName')) {
            $responseParameters->set('upload_limits', $this->uploadLimits);
        }

        // The listing draws each category's thumbnail and counts its medias, which an automatic one only has once it has been handed the list it shows (see GalleryAutomaticProvider)
        if (Crud::PAGE_INDEX === $responseParameters->get('pageName')) {
            $entities = $responseParameters->get('entities');
            $categories = [];
            if (is_iterable($entities)) {
                foreach ($entities as $entityDto) {
                    $instance = $entityDto instanceof EntityDto ? $entityDto->getInstance() : null;
                    if ($instance instanceof GalleryCategory) {
                        $categories[] = $instance;
                    }
                }
            }
            $this->automaticProvider->hydrate($categories);

            return $responseParameters;
        }

        if (Crud::PAGE_EDIT !== $responseParameters->get('pageName')) {
            return $responseParameters;
        }

        // The language tabs above the form (see ContentLocaleCrudTrait)
        $this->addContentLocaleParameters($responseParameters);

        $category = $responseParameters->get('entity')?->getInstance();
        $mediaEditUrls = [];

        if ($category instanceof GalleryCategory) {
            // The medias the screen actually lists, its own or the last additions of the whole gallery (see mediasShown)
            $medias = $this->mediasShown($category);

            // The automatic gallery takes no upload, holds no trash and arranges nothing: its medias belong to other categories, which is where each of them is added, trashed and ordered
            if ($category->isAutomatic()) {
                $responseParameters->set('medias_automatic', true);
                // The last additions gallery alone is grouped by day, one heading per upload session, the prints being listed as one grid
                $responseParameters->set('medias_by_day', GalleryCategory::AUTOMATIC_LATEST === $category->getAutomaticKind()
                    ? $this->latestProvider->getMediasByDay()
                    : []);
                $responseParameters->set('medias_trash', false);
                $responseParameters->set('medias_trash_count', 0);
            } else {
                // The "Add medias" button sits with the medias rather than up in the toolbar, where it was above the blocks collection and its own "add" button (see gallery_category_edit.html.twig)
                $responseParameters->set('media_upload_url', $this->uploadMediasUrl($category));

                $responseParameters->set('medias_trash', $this->isMediasTrash());
                $responseParameters->set('medias_trash_count', count(array_filter(
                    $category->getMedias()->toArray(),
                    static fn (GalleryMedia $media): bool => $media->isDeleted()
                )));
            }

            $responseParameters->set('medias', $medias);

            // Likes under each thumbnail, counted once for the whole grid by the same service as the library contact sheet
            $responseParameters->set('media_likes', $this->likeCounter->count($medias));

            // The galleries the medias toolbar offers to move a selection into - the same list the media's own edit form offers (see moveTarget), minus the one being looked at, which is where they already are
            $responseParameters->set('move_targets', array_values(array_filter(
                $this->galleryCategoryRepository->findAllOrdered(),
                static fn (GalleryCategory $target): bool => !$target->isAutomatic() && $target !== $category
            )));

            // Built from the shown list, not the category's collection, as automatic gallery medias belong to others yet must return here once saved
            foreach ($medias as $media) {
                $mediaEditUrls[$media->getId()] = $this->adminUrlGenerator
                    ->setController(GalleryMediaCrudController::class)
                    ->setAction(Action::EDIT)
                    ->setEntityId($media->getId())
                    ->set('category', $category->getId())
                    ->generateUrl()
                ;
            }
        }

        $responseParameters->set('media_edit_urls', $mediaEditUrls);

        return $responseParameters;
    }

    // What the edit screen lists (held, trashed or automatic list), the selection actions reading the same list so they act on what was shown
    /** @return list<GalleryMedia> */
    private function mediasShown(GalleryCategory $category): array
    {
        if ($category->isAutomatic()) {
            return $this->automaticProvider->getMedias($category);
        }

        if ($this->isMediasTrash()) {
            return array_values(array_filter(
                $category->getMedias()->toArray(),
                static fn (GalleryMedia $media): bool => $media->isDeleted()
            ));
        }

        return $this->galleryMediaRepository->findByCategory($category);
    }

    // Moves checked medias of this category to the trash, files and likes kept since the trash is reversible
    #[AdminRoute('/{entityId}/delete-medias', options: ['methods' => ['POST']])]
    public function deleteMedias(AdminContext $context, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted($this->roleNeeded());

        [$category, $url] = $this->mediaSelectionContext($context);

        if (!$this->isCsrfTokenValid(self::DELETE_MEDIAS_CSRF_TOKEN, $request->request->getString('_token'))) {
            return $this->redirect($url);
        }

        $medias = $this->selectedMedias($category, $request, deleted: false);

        // Same move to trash the media CRUD makes one at a time: the files stay, and so does the row, until the media is dropped from the trash screen
        $this->galleryTrash->trashMedias($entityManager, $medias, $category);

        if (!$medias->isEmpty()) {
            $this->addFlash('success', $this->translator->trans('label.gallery_medias_trashed', ['%count%' => $medias->count()], 'gallery'));
        }

        return $this->redirect($url);
    }

    // Puts the checked medias back in the grid - the mirror of deleteMedias(), on the same selection form and the same route shape, only reachable from the trash view of the category's edit screen
    #[AdminRoute('/{entityId}/restore-medias', options: ['methods' => ['POST']])]
    public function restoreMedias(AdminContext $context, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted($this->roleNeeded());

        [$category, $url] = $this->mediaSelectionContext($context, trash: true);

        if (!$this->isCsrfTokenValid(self::DELETE_MEDIAS_CSRF_TOKEN, $request->request->getString('_token'))) {
            return $this->redirect($url);
        }

        $medias = $this->selectedMedias($category, $request, deleted: true);

        // Back at the end of the gallery, their urls released (see GalleryTrash::restoreMedias)
        $this->galleryTrash->restoreMedias($entityManager, $category, $medias);

        if (!$medias->isEmpty()) {
            $this->addFlash('success', $this->translator->trans('label.gallery_medias_restored', ['%count%' => $medias->count()], 'gallery'));
        }

        return $this->redirect($url);
    }

    // Permanently removes the checked medias and files, the only path in this bundle doing so, held at the admin role
    #[AdminRoute('/{entityId}/delete-medias-permanently', options: ['methods' => ['POST']])]
    public function deleteMediasPermanently(AdminContext $context, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted((string) $this->configService->get('site-role-admin'));

        [$category, $url] = $this->mediaSelectionContext($context, trash: true);

        if (!$this->isCsrfTokenValid(self::DELETE_MEDIAS_CSRF_TOKEN, $request->request->getString('_token'))) {
            return $this->redirect($url);
        }

        $medias = $this->selectedMedias($category, $request, deleted: true);

        // Their urls left answering 410 Gone, the sitemap having declared them, and their likes dropped once they are gone (see GalleryTrash::purgeMedias)
        $this->galleryTrash->purgeMedias($entityManager, $category, $medias);

        if (!$medias->isEmpty()) {
            $this->addFlash('success', $this->translator->trans('label.gallery_medias_deleted_permanently', ['%count%' => $medias->count()], 'gallery'));
        }

        return $this->redirect($url);
    }

    // The category the posted selection belongs to, and the screen to return to - the three selection actions share it rather than each rebuilding the same two things
    /** @return array{GalleryCategory, string} */
    private function mediaSelectionContext(AdminContext $context, bool $trash = false): array
    {
        $category = $context->getEntity()->getInstance();
        if (!$category instanceof GalleryCategory) {
            throw $this->createNotFoundException();
        }

        $url = $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::EDIT)
            ->setEntityId($category->getId())
        ;

        return [$category, $trash ? $url->set('mediasTrash', 1)->generateUrl() : $url->generateUrl()];
    }

    // Applies the field named by the pressed button to all checked medias of this category, the other toolbar controls being ignored
    #[AdminRoute('/{entityId}/edit-medias', options: ['methods' => ['POST']])]
    public function editMedias(AdminContext $context, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted($this->roleNeeded());

        $category = $context->getEntity()->getInstance();
        if (!$category instanceof GalleryCategory) {
            throw $this->createNotFoundException();
        }

        $url = $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::EDIT)
            ->setEntityId($category->getId())
            ->generateUrl()
        ;

        $field = $request->request->getString('field');
        if (!\in_array($field, self::EDITABLE_FIELDS, true) || !$this->isCsrfTokenValid(self::EDIT_MEDIAS_CSRF_TOKEN, $request->request->getString('_edit_token'))) {
            return $this->redirect($url);
        }

        // An empty credits box clears the credits and an unchecked box unsets the rights, the only way to blank them on a whole selection
        $credits = $request->request->getString('credits') ?: null;
        if (!$this->fitsColumn($credits, 255)) {
            return $this->redirect($url);
        }

        $medias = $this->selectedMedias($category, $request);
        foreach ($medias as $media) {
            match ($field) {
                'credits' => $media->setCredits($credits),
                'rightsReserved' => $media->setRightsReserved($request->request->getBoolean('rightsReserved')),
                'hidden' => $media->setHidden($request->request->getBoolean('hidden')),
                // Marks a whole selection as sellable, offered sizes being worked out from each file (GalleryPrintService::getOffers)
                default => $media->setPrintable($request->request->getBoolean('printable')),
            };
        }
        $entityManager->flush();

        if (!$medias->isEmpty()) {
            $this->addFlash('success', $this->translator->trans('label.gallery_medias_updated', ['%count%' => $medias->count()], 'gallery'));
        }

        return $this->redirect($url);
    }

    // Moves the checked medias of this category into another gallery (see GalleryMediaMover), renumbering the titles only when a title root is given
    #[AdminRoute('/{entityId}/move-medias', options: ['methods' => ['POST']])]
    public function moveMedias(AdminContext $context, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted($this->roleNeeded());

        [$category, $url] = $this->mediaSelectionContext($context);

        if (!$this->isCsrfTokenValid(self::DELETE_MEDIAS_CSRF_TOKEN, $request->request->getString('_token'))) {
            return $this->redirect($url);
        }

        // Read before the arrival gallery is settled: creating one on the spot for a selection that turns out to be empty would leave an empty gallery behind
        $medias = $this->selectedMedias($category, $request, deleted: false);
        if ($medias->isEmpty()) {
            return $this->redirect($url);
        }

        // The title root numbers each media under the title's column, so a longer one is refused before anything moves
        if (!$this->fitsColumn($request->request->getString('titleRoot'), GalleryMedia::TITLE_ROOT_MAX_LENGTH)) {
            return $this->redirect($url);
        }

        // Checked again here rather than trusted from the select: the posted id is a request like any other, and a gallery holding no media of its own would take photographs out of every grid at once
        $target = $this->moveTarget($entityManager, $request);
        if (null === $target) {
            return $this->redirect($url);
        }

        $moved = $this->galleryMediaMover->move($entityManager, $medias, $target, $request->request->getString('titleRoot'));
        $entityManager->flush();

        if ($moved > 0) {
            $this->addFlash('success', $this->translator->trans('label.gallery_medias_moved', [
                '%count%' => $moved,
                '%category%' => (string) $target->getTitle(),
            ], 'gallery'));
        }

        return $this->redirect($url);
    }

    // Destination gallery, existing or created from the toolbar title; nothing is preselected, so an empty choice is refused with a flash
    private function moveTarget(EntityManagerInterface $entityManager, Request $request): ?GalleryCategory
    {
        $posted = $request->request->getString('targetCategory');
        if (self::MOVE_TARGET_NEW === $posted) {
            return $this->createMoveTarget($entityManager, $request->request->getString('newCategoryTitle'));
        }

        $target = $this->existingMoveTarget((int) $posted);
        if (null === $target) {
            $this->addFlash('danger', $this->translator->trans('label.gallery_medias_move_refused', [], 'gallery'));
        }

        return $target;
    }

    // Only categories holding their own medias and not trashed, as a media moved elsewhere would vanish from every grid
    private function existingMoveTarget(int $id): ?GalleryCategory
    {
        $target = $id > 0 ? $this->galleryCategoryRepository->find($id) : null;

        return $target instanceof GalleryCategory && !$target->isAutomatic() && !$target->isDeleted() ? $target : null;
    }

    // Creates the destination gallery, refusing a slug collision since the slug is its natural key, and persists it for the caller's flush
    private function createMoveTarget(EntityManagerInterface $entityManager, string $title): ?GalleryCategory
    {
        $title = trim($title);
        $slug = '' === $title ? '' : $this->categoryUrls->slug($title);
        if ('' === $slug) {
            $this->addFlash('danger', $this->translator->trans('label.gallery_medias_move_refused', [], 'gallery'));

            return null;
        }

        // The columns' lengths, which the category form's constraints check and this shortcut has to check itself
        if (!$this->fitsColumn($title, 255) || !$this->fitsColumn($slug, 100)) {
            return null;
        }

        if ($this->galleryCategoryRepository->findOneBySlug($slug) instanceof GalleryCategory) {
            $this->addFlash('danger', $this->translator->trans('label.gallery_medias_move_slug_taken', ['%slug%' => $slug], 'gallery'));

            return null;
        }

        $target = new GalleryCategory()
            ->setSlug($slug)
            ->setTitle($title)
        ;

        $this->categoryUrls->release($entityManager, $target);
        $entityManager->persist($target);

        return $target;
    }

    // Whether a posted text fits the column it is written to, the admin being told otherwise rather than met by a database error
    private function fitsColumn(?string $value, int $max): bool
    {
        if (mb_strlen((string) $value) <= $max) {
            return true;
        }

        $this->addFlash('danger', $this->translator->trans('label.gallery_text_too_long', ['%max%' => $max], 'gallery'));

        return false;
    }

    // Zips the checked medias' highres or originals, read only, hence editor role, and offered from both grid and trash
    #[AdminRoute('/{entityId}/download-medias', options: ['methods' => ['POST']])]
    public function downloadMedias(AdminContext $context, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->roleNeeded());

        [$category, $url] = $this->mediaSelectionContext($context, trash: $this->isMediasTrash());

        $variant = $request->request->getString('variant');
        if (!\in_array($variant, GalleryMediaArchiver::VARIANTS, true) || !$this->isCsrfTokenValid(self::DELETE_MEDIAS_CSRF_TOKEN, $request->request->getString('_token'))) {
            return $this->redirect($url);
        }

        // No trash filter here: reading files is harmless either way, and originals are most wanted before dropping them
        $medias = $this->selectedMedias($category, $request);
        if ($medias->isEmpty()) {
            return $this->redirect($url);
        }

        // Weighed before writing anything: a too large selection is refused with its size, never truncated
        $weight = $this->galleryMediaArchiver->weigh($medias, $variant);
        if ($weight > GalleryMediaArchiver::MAX_TOTAL_BYTES) {
            $this->addFlash('danger', $this->translator->trans('label.gallery_medias_download_too_large', [
                '%size%' => $this->megabytes($weight),
                '%limit%' => $this->megabytes(GalleryMediaArchiver::MAX_TOTAL_BYTES),
            ], 'gallery'));

            return $this->redirect($url);
        }

        // A write failure (full disk) gets its own message rather than "nothing to download"
        try {
            $archive = $this->galleryMediaArchiver->archive($medias, $variant, (string) $category->getSlug());
        } catch (\RuntimeException) {
            $this->addFlash('danger', $this->translator->trans('label.gallery_medias_download_failed', [], 'gallery'));

            return $this->redirect($url);
        }

        // Nothing on disk for the whole selection - originals asked of a batch uploaded without keeping any, most of the time, which is a message to read rather than an empty zip to open
        if (null === $archive) {
            $this->addFlash('warning', $this->translator->trans('label.gallery_medias_download_empty', [], 'gallery'));

            return $this->redirect($url);
        }

        return $archive;
    }

    // The size a flash states, in whole megabytes - the byte count is what the archiver measures and nobody reads
    private function megabytes(int $bytes): int
    {
        return (int) round($bytes / 1048576);
    }

    // Keeps only ids the category holds and matching the trash state, so the normal grid cannot reach permanent deletion with the shared token
    private function selectedMedias(GalleryCategory $category, Request $request, ?bool $deleted = null): Collection
    {
        $ids = array_map(static fn (mixed $id): int => \is_scalar($id) ? (int) $id : 0, $request->request->all('mediaIds'));

        // An automatic gallery holds no medias, so the selection is restricted to the listed ones, others being dropped
        $medias = $category->isAutomatic()
            ? new ArrayCollection($this->automaticProvider->getMedias($category))
            : $category->getMedias();

        return $medias->filter(static fn (GalleryMedia $media): bool => \in_array($media->getId(), $ids, true)
            && (null === $deleted || $media->isDeleted() === $deleted));
    }

    // Saves drag order and cover from the grid via gallery-media-sort.js, only for this category's medias, a foreign cover id leaving it random
    #[AdminRoute('/{entityId}/medias-layout', options: ['methods' => ['POST']])]
    public function saveMediasLayout(AdminContext $context, Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted($this->roleNeeded());

        $category = $context->getEntity()->getInstance();
        if (!$category instanceof GalleryCategory) {
            throw $this->createNotFoundException();
        }

        // The token travels as a header, the body carrying the layout alone - same shape as UiBundle's BlockMoveController, this being the same kind of call
        if (!$this->isCsrfTokenValid(self::MEDIAS_LAYOUT_CSRF_TOKEN, $request->headers->get('X-CSRF-Token'))) {
            return new JsonResponse(['error' => 'invalid_csrf'], 419);
        }

        // The trash is left out of both the order and the cover: a trashed media is neither arranged nor displayed, and renumbering it would push its position over those of the medias still online
        $medias = [];
        foreach ($category->getMedias() as $media) {
            if (!$media->isDeleted()) {
                $medias[$media->getId()] = $media;
            }
        }

        // Renumbers from 0 in posted order, so gaps left by deleted medias get closed
        $position = 0;
        foreach ($request->request->all('mediaOrder') as $id) {
            $media = $medias[\is_scalar($id) ? (int) $id : 0] ?? null;
            if (null !== $media) {
                $media->setPosition($position++);
            }
        }

        // Read as a string, the "random" radio posting an empty value that getInt() refuses outright
        $category->setCoverMedia($medias[(int) $request->request->getString('coverMediaId')] ?? null);
        $entityManager->flush();

        return new JsonResponse(['saved' => true]);
    }

    // Draws the qr code of the gallery's public page shown on its edit screen, generated on the fly and built on 'site-url' rather than the back-office's request, as what is printed has to reach the public
    #[AdminRoute('/{entityId}/qrcode')]
    public function qrcode(AdminContext $context, QrCodeGenerator $qrCodeGenerator): Response
    {
        $this->denyAccessUnlessGranted($this->roleNeeded());

        $category = $context->getEntity()->getInstance();
        $url = rtrim((string) $this->configService->get('site-url'), '/')
            . $this->generateUrl('gallery_category', ['category' => $category->getSlug()]);

        return $qrCodeGenerator->response($qrCodeGenerator->generate($url, new QrCodeOptions(size: 250, margin: 10)), $context->getRequest());
    }

    // Zips checked categories with medias and files for re-upload via ConfigBundle's ContentImportController, ROLE_ADMIN only
    #[AdminRoute]
    public function exportSelection(AdminContext $context, BatchActionDto $batchActionDto): Response
    {
        $this->denyAccessUnlessGranted($this->roleNeeded());

        if (GalleryCategory::class !== $batchActionDto->getEntityFqcn()) {
            throw new BadRequestHttpException();
        }

        if (!$this->isCsrfTokenValid('ea-batch-action-exportSelection-' . $batchActionDto->getEntityFqcn(), $batchActionDto->getCsrfToken())) {
            return $this->redirect($this->adminUrlGenerator->setController(self::class)->setAction(Action::INDEX)->generateUrl());
        }

        $categories = $this->galleryCategoryRepository->findBy(['id' => $batchActionDto->getEntityIds()]);
        $data = $this->galleryExportProvider->serialize($categories);

        return $this->contentExporter->export(GalleryImportProvider::KIND, $data['items'], $data['files']);
    }

    // What ContentLocaleCrudTrait needs of this screen, so the trait touches no property it did not declare
    protected function adminContextProvider(): AdminContextProviderInterface
    {
        return $this->adminContextProvider;
    }

    protected function contentLocaleScreen(): ContentLocaleScreen
    {
        return $this->contentLocaleScreen;
    }

    protected function galleryTranslator(): GalleryTranslator
    {
        return $this->galleryTranslator;
    }

    // The labels this screen already gives those fields, so nothing on a language screen is called something else than on the screen the row was written on
    /** @return array<string, TranslatableInterface> */
    protected function translationFieldLabels(): array
    {
        return [
            'title' => t('label.title', [], 'gallery'),
            'summarySocialNetwork' => t('label.summary_social_network', [], 'config'),
        ];
    }
}
