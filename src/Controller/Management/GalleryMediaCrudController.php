<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Controller\Management;

use c975L\ConfigBundle\Management\ContentLocaleScreen;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\GalleryBundle\Controller\Management\Trait\ContentLocaleCrudTrait;
use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Field\GalleryDataField;
use c975L\GalleryBundle\Repository\GalleryCategoryRepository;
use c975L\GalleryBundle\Service\GalleryCustomizationRegistry;
use c975L\GalleryBundle\Service\GalleryEditions;
use c975L\GalleryBundle\Service\GalleryMediaLikeCounter;
use c975L\GalleryBundle\Service\GalleryMediaMover;
use c975L\GalleryBundle\Service\GalleryMediaSlugger;
use c975L\GalleryBundle\Service\GallerySocialContentSource;
use c975L\GalleryBundle\Service\GalleryTranslator;
use c975L\GalleryBundle\Service\GalleryTrash;
use c975L\GalleryBundle\Service\GalleryUrlRedirector;
use c975L\GalleryBundle\Service\UploadLimits;
use c975L\UiBundle\Contract\SocialContentStatusProviderInterface;
use c975L\UiBundle\Contract\VichWatermarkableInterface;
use c975L\UiBundle\Model\SocialContentStatus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Constraints\File as FileConstraint;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Vich\UploaderBundle\Form\Type\VichFileType;
use Vich\UploaderBundle\Form\Type\VichImageType;

use function Symfony\Component\Translation\t;

// Edits one media at a time, its index listing the whole library as a contact sheet, same tile as the category grid
class GalleryMediaCrudController extends AbstractCrudController
{
    use ContentLocaleCrudTrait;

    public function __construct(
        private readonly AdminContextProviderInterface $adminContextProvider,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly ConfigServiceInterface $configService,
        private readonly ContentLocaleScreen $contentLocaleScreen,
        private readonly GalleryCustomizationRegistry $customizationRegistry,
        private readonly GalleryMediaLikeCounter $likeCounter,
        private readonly GalleryMediaMover $mediaMover,
        private readonly GalleryMediaSlugger $mediaSlugger,
        private readonly GalleryEditions $galleryEditions,
        private readonly GalleryTranslator $galleryTranslator,
        private readonly GalleryUrlRedirector $urlRedirector,
        private readonly GalleryTrash $galleryTrash,
        private readonly TranslatorInterface $translator,
        private readonly UploadLimits $uploadLimits,
        private readonly ?SocialContentStatusProviderInterface $socialStatuses = null,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return GalleryMedia::class;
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
            ->setEntityLabelInSingular(t('label.gallery_media', [], 'gallery'))
            ->setEntityLabelInPlural(t('label.gallery_medias', [], 'gallery'))
            ->setEntityPermission($this->roleNeeded())
            // Newest first, on the one column carrying an index of its own (see GalleryMedia) - a library is read from what has just come in, where a category's own grid is read in the order an admin arranged it
            ->setDefaultSort(['createdAt' => 'DESC'])
            // Named rather than left to EasyAdmin, which searches every text column there is - a filename and a slug would answer for words no admin typed looking for them
            ->setSearchFields(['title', 'description', 'credits'])
            // A thumbnail grid rather than a table of rows, a contact sheet being read as images
            ->overrideTemplate('crud/index', '@c975LGallery/management/gallery_media_index.html.twig')
            ->overrideTemplate('crud/edit', '@c975LGallery/management/gallery_media_edit.html.twig')
        ;
    }

    // Excludes trashed medias and medias of trashed galleries, keeps hidden ones, and fetches each category since thumbnails name it
    #[\Override]
    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        return parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters)
            ->andWhere('entity.isDeleted = false')
            ->innerJoin('entity.category', 'sheetCategory')
            ->addSelect('sheetCategory')
            ->andWhere('sheetCategory.isDeleted = false')
        ;
    }

    // Filters for gallery, on sale, masked and rights, automatic galleries being left out of the category filter
    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('category', t('label.gallery_category', [], 'gallery'))
                ->setFormTypeOption('value_type_options.query_builder', static fn (GalleryCategoryRepository $repository): QueryBuilder => $repository
                    ->createQueryBuilder('c')
                    ->andWhere('c.automaticKind IS NULL')
                    ->andWhere('c.isDeleted = false')
                    // Alphabetically, as every other list of the galleries is (see GalleryCategoryRepository::findAllOrdered) - a category carries no rank of its own, only its medias do
                    ->orderBy('c.title', \SortDirection::Ascending)))
            ->add(BooleanFilter::new('printable', t('label.gallery_media_printable', [], 'gallery')))
            ->add(BooleanFilter::new('hidden', t('label.gallery_media_hidden', [], 'gallery')))
            ->add(BooleanFilter::new('rightsReserved', t('label.rights_reserved', [], 'gallery')))
        ;
    }

    // Likes and social posts fetched once for the whole index page, plus language tabs on the edit screen
    #[\Override]
    public function configureResponseParameters(KeyValueStore $responseParameters): KeyValueStore
    {
        if (Crud::PAGE_EDIT === $responseParameters->get('pageName')) {
            $this->addContentLocaleParameters($responseParameters);
        }

        if (Crud::PAGE_INDEX !== $responseParameters->get('pageName')) {
            return $responseParameters;
        }

        $medias = $this->shownMedias($responseParameters->get('entities'));
        $responseParameters->set('media_likes', $this->likeCounter->count($medias));
        $responseParameters->set('media_social', $this->socialBadges($medias));

        return $responseParameters;
    }

    // Whether a social post holds each photograph the page draws - reserved by a draft, or published - asked once for the page, and empty on a site without SocialBundle
    /**
     * @param list<GalleryMedia> $medias
     *
     * @return array<string, array{published: bool, label: string}>
     */
    private function socialBadges(array $medias): array
    {
        if (null === $this->socialStatuses || [] === $medias) {
            return [];
        }

        // The date's format is the language's own: "09/10" reads as the 10th of September in English
        $format = $this->translator->trans('label.gallery_media_social_date_format', [], 'gallery');
        $ids = array_map(static fn (GalleryMedia $media): string => (string) $media->getId(), $medias);

        return array_map(
            fn (SocialContentStatus $status): array => [
                'published' => $status->isPublished(),
                'label' => $this->translator->trans('label.gallery_media_social_' . $status->state, ['%date%' => $status->at->format($format)], 'gallery'),
            ],
            $this->socialStatuses->getStatuses(GallerySocialContentSource::SOURCE_TYPE, $ids),
        );
    }

    // The medias the page actually draws, read off the dtos EasyAdmin hands the template
    /** @return list<GalleryMedia> */
    private function shownMedias(mixed $entities): array
    {
        if (!is_iterable($entities)) {
            return [];
        }

        $medias = [];
        foreach ($entities as $entityDto) {
            $instance = $entityDto instanceof EntityDto ? $entityDto->getInstance() : null;
            if ($instance instanceof GalleryMedia) {
                $medias[] = $instance;
            }
        }

        return $medias;
    }

    // The "category" parameter tells apart a gallery visit, returning to its edit screen, from the sidebar contact sheet of the whole library
    #[\Override]
    public function index(AdminContext $context): KeyValueStore | Response
    {
        $categoryId = $context->getRequest()->query->getInt('category');
        if ($categoryId < 1) {
            return parent::index($context);
        }

        return $this->redirect($this->adminUrlGenerator
            ->setController(GalleryCategoryCrudController::class)
            ->unset('category')
            ->setAction(Action::EDIT)
            ->setEntityId($categoryId)
            ->generateUrl());
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        // Leaves an edit without saving, returning to the media's category or to the contact sheet
        $cancelAction = Action::new('cancel', $this->translator->trans('action.cancel', [], 'EasyAdminBundle'), 'fa fa-times')
            ->linkToCrudAction(Action::INDEX);

        return $actions
            // The contact sheet is a screen of its own since the index stopped redirecting, so it states the same bar its sidebar entry announces (see MenuProvider)
            ->setPermission(Action::INDEX, $this->roleNeeded())
            ->setPermission(Action::EDIT, $this->roleNeeded())
            ->setPermission(Action::DELETE, $this->roleNeeded())
            // Medias are only ever created in bulk, from a category's own "add medias" action (see GalleryCategoryCrudController) - never one at a time, and never from here, where no category is picked
            ->disable(Action::NEW)
            ->add(Crud::PAGE_EDIT, $cancelAction)
            // The edit form carries its own delete button: the contact sheet its index draws offers no row action at all, a thumbnail being the link to the form and nothing else (see gallery_media_index.html.twig)
            ->add(Crud::PAGE_EDIT, Action::DELETE)
            // Detail adds no information beyond what edit already shows
            ->disable(Action::DETAIL)
        ;
    }

    // The edit form, handing what a language screen wrote over to the translator (see ContentLocaleCrudTrait) and reading the watermark back everywhere else
    #[\Override]
    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        $formBuilder = parent::createEditFormBuilder($entityDto, $formOptions, $context);
        $this->stageContentLocale($formBuilder);

        // A language screen carries no watermark field for the listener to read
        return null !== $this->contentLocale() ? $formBuilder : $this->addWatermark($formBuilder);
    }

    // Carries the unmapped watermark answers to the media on submit, before the flush that stamps the new file; ignored without a new file
    private function addWatermark(FormBuilderInterface $formBuilder): FormBuilderInterface
    {
        $formBuilder->addEventListener(FormEvents::POST_SUBMIT, static function (FormEvent $event): void {
            $media = $event->getData();
            if (!$media instanceof GalleryMedia) {
                return;
            }

            $form = $event->getForm();
            $media
                ->setWatermark((bool) $form->get('watermark')->getData())
                ->setWatermarkPosition($form->get('watermarkPosition')->getData())
            ;
        });

        return $formBuilder;
    }

    // Updated media - a media's public url moves when its slug is edited, and when it is moved to another gallery, the gallery's own slug being the segment above it, its files following it there
    #[\Override]
    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof GalleryMedia) {
            $original = $entityManager->getUnitOfWork()->getOriginalEntityData($entityInstance);

            // Slug is normalized, never rebuilt from the title to avoid redirects, but checked unique within the category and rebuilt when emptied
            $this->mediaSlugger->assign($entityInstance, $entityInstance->getSlug());

            $this->redirectUrlChange($entityManager, $original, $entityInstance);

            // An edition is a promise made in public: once announced, a change is put back and the admin told (see GalleryEditions::settle)
            if (!$this->galleryEditions->settle($entityInstance, $original['editionSize'] ?? null)) {
                $this->addFlash('warning', $this->translator->trans('label.gallery_edition_frozen', [], 'gallery'));
            }

            // Changing category here also moves media: files and ranks follow, a rank typed by the admin being honoured
            $source = $original['category'] ?? null;
            $this->mediaMover->follow(
                $entityInstance,
                $source instanceof GalleryCategory ? $source : null,
                ($original['position'] ?? null) !== $entityInstance->getPosition(),
            );
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    // Both urls are generated rather than concatenated, the first segment being the configured route prefix (see GalleryRoutePrefix)
    private function redirectUrlChange(EntityManagerInterface $entityManager, array $original, GalleryMedia $media): void
    {
        $originalCategory = $original['category'] ?? null;
        $originalSlug = $original['slug'] ?? null;

        // A media stored before slugs existed has none to redirect from, and there is no old url to preserve either - it simply starts being reachable under its new one
        if (!$originalCategory instanceof GalleryCategory || !\is_string($originalSlug)) {
            return;
        }

        $this->urlRedirector->record(
            $entityManager,
            $this->generateUrl('gallery_media', ['category' => $originalCategory->getSlug(), 'slug' => $originalSlug]),
            $this->generateUrl('gallery_media', ['category' => $media->getCategory()?->getSlug(), 'slug' => $media->getSlug()]),
        );
    }

    // Trashes the media: page answers 410, row and files stay until permanent deletion, and no "gone" Redirect since it would outlive a restore
    #[\Override]
    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof GalleryMedia) {
            // The cover released as for a whole selection of the category screen, the two ways to trash a media leaving the category in the same state (see GalleryTrash::trashMedias)
            $this->galleryTrash->trashMedias($entityManager, [$entityInstance]);

            return;
        }

        parent::deleteEntity($entityManager, $entityInstance);
    }

    // The site's own media fields, rendered from its declared form type, none if it declares none
    /** @return list<GalleryDataField> */
    private function dataFields(): array
    {
        $formType = $this->customizationRegistry->getMediaDataFormType();

        if (null === $formType) {
            return [];
        }

        return [
            GalleryDataField::new('data', t('label.data', [], 'gallery'))
                ->setFormType($formType),
        ];
    }

    // The media's fields, gathered from one private method per group, the files last
    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        // Same edit screen in another language, only its translatable texts, files, slugs, sizes, prices and credits being shared by all languages
        $contentLocale = Crud::PAGE_EDIT === $pageName ? $this->contentLocale() : null;
        if (null !== $contentLocale) {
            return $this->translationFields($contentLocale);
        }

        return [
            ...$this->mediaFields(),
            ...$this->dataFields(),
            ...$this->fileFields(),
        ];
    }

    // The media's own fields, from its gallery down to its edition size
    /** @return list<FieldInterface> */
    private function mediaFields(): array
    {
        return [
            // Only galleries showing their medias are offered, a media moved to an automatic or trashed one vanishing from every grid
            AssociationField::new('category')
                ->setLabel(t('label.gallery_category', [], 'gallery'))
                ->setQueryBuilder(static fn (QueryBuilder $queryBuilder): QueryBuilder => $queryBuilder
                    ->andWhere('entity.automaticKind IS NULL')
                    ->andWhere('entity.isDeleted = false'))
                ->setRequired(true),

            Field::new('file')
                ->setLabel(t('label.file', [], 'gallery'))
                ->setFormType(VichImageType::class)
                ->setFormTypeOptions([
                    'required' => false,
                    'allow_delete' => false,
                    'download_uri' => true,
                    'asset_helper' => true,
                    'delete_label_translation_domain' => 'messages',
                    'constraints' => [
                        new FileConstraint(maxSize: '10M'),
                    ],
                ])
                ->onlyOnForms(),

            // Name and alt text, freely editable since it no longer drives the slug or any public url
            TextField::new('title')
                ->setLabel(t('label.title', [], 'gallery'))
                ->setRequired(true)
                ->setHelp(t('label.gallery_media_title_help', [], 'gallery')),

            // The only field moving a public url, hence locked until confirmed, and never resynced from the title unless emptied
            SlugField::new('slug')
                ->setLabel(t('label.slug', [], 'gallery'))
                ->setTargetFieldName('title')
                ->setHelp(t('label.gallery_media_slug_help', [], 'gallery'))
                ->setUnlockConfirmationMessage(t('confirm.media_slug_change', [], 'gallery')),

            // The caption shown under the media on its own page, as long as it needs to be - hidden from the grid, where a paragraph per row would bury the thumbnails it exists to show
            TextareaField::new('description')
                ->setLabel(t('label.description', [], 'gallery'))
                ->setHelp(t('label.gallery_media_description_help', [], 'gallery'))
                ->setRequired(false)
                // Opt-in marker read by the block form theme, which is what puts Donovan under a plain textarea
                ->setFormTypeOption('attr', ['data-ai-rephrase' => true])
                ->hideOnIndex(),

            TextField::new('credits')
                ->setLabel(t('label.credits', [], 'gallery')),

            BooleanField::new('rightsReserved')
                ->setLabel(t('label.rights_reserved', [], 'gallery')),

            BooleanField::new('hidden')
                ->setLabel(t('label.gallery_media_hidden', [], 'gallery'))
                ->setHelp(t('help.gallery_media_hidden', [], 'gallery')),

            BooleanField::new('printable')
                ->setLabel(t('label.gallery_media_printable', [], 'gallery'))
                ->setHelp(t('help.gallery_media_printable', [], 'gallery')),

            // Left empty, printed on demand without end; filled, an edition whose register is written on save, so it cannot be raised later
            IntegerField::new('editionSize')
                ->setLabel(t('label.gallery_media_edition_size', [], 'gallery'))
                ->setHelp(t('help.gallery_media_edition_size', [], 'gallery')),
        ];
    }

    // The fields answering for the files: the watermark of an upload, the video and the position
    /** @return list<FieldInterface> */
    private function fileFields(): array
    {
        return [
            // Unmapped watermark pair for a replacement upload, asked again as a media keeps no flag from its batch, and read back on submit
            Field::new('watermark')
                ->setLabel(t('label.gallery_watermark', [], 'gallery'))
                ->setHelp(t('label.gallery_media_watermark_help', [], 'gallery'))
                ->setFormType(CheckboxType::class)
                ->setFormTypeOptions([
                    'mapped' => false,
                    'required' => false,
                    'label_attr' => ['class' => 'checkbox-switch'],
                ])
                ->onlyOnForms(),

            Field::new('watermarkPosition')
                ->setLabel(t('label.gallery_watermark_position', [], 'gallery'))
                ->setHelp(t('label.gallery_batch_watermark_position_help', [], 'gallery'))
                ->setFormType(ChoiceType::class)
                // Choice labels are translation keys, not t() calls: they are array keys, and an array key can only be a string
                ->setFormTypeOptions([
                    'mapped' => false,
                    'required' => false,
                    // t() rather than the key alone: "choice_translation_domain" only covers the choices, the placeholder being translated in the form's own domain - EasyAdmin's here, where the key does not exist
                    'placeholder' => t('label.gallery_watermark_position_default', [], 'gallery'),
                    'choice_translation_domain' => 'gallery',
                    'choices' => [
                        'label.gallery_watermark_top_left' => VichWatermarkableInterface::POSITION_TOP_LEFT,
                        'label.gallery_watermark_top_right' => VichWatermarkableInterface::POSITION_TOP_RIGHT,
                        'label.gallery_watermark_bottom_right' => VichWatermarkableInterface::POSITION_BOTTOM_RIGHT,
                        'label.gallery_watermark_bottom_left' => VichWatermarkableInterface::POSITION_BOTTOM_LEFT,
                    ],
                ])
                ->onlyOnForms(),

            // The image is the grid thumbnail and video poster; the url field reads the platform from a pasted address, http(s) only since javascript: would run in an iframe
            UrlField::new('externalUrl')
                ->setLabel(t('label.gallery_external_url', [], 'gallery'))
                ->setHelp(t('label.gallery_external_url_help', [], 'gallery'))
                ->allowedProtocols(['http', 'https'])
                ->setRequired(false),

            // The site's own video file wins over the url, and its ceiling is php's own rather than the bundle's 20 MiB, which would refuse any worthwhile video
            Field::new('videoFile')
                ->setLabel(t('label.gallery_video_file', [], 'gallery'))
                ->setHelp(t('label.gallery_video_file_help', ['%size%' => $this->uploadLimits->toMegabytes($this->uploadLimits->getMaxVideoFileSize())], 'gallery'))
                ->setFormType(VichFileType::class)
                ->setFormTypeOptions([
                    'required' => false,
                    'allow_delete' => true,
                    'download_uri' => true,
                    'asset_helper' => true,
                    'delete_label_translation_domain' => 'messages',
                    'constraints' => [
                        new FileConstraint(
                            maxSize: $this->uploadLimits->getMaxVideoFileSize(),
                            mimeTypes: GalleryMedia::VIDEO_MIME_TYPES,
                        ),
                    ],
                    'attr' => ['accept' => implode(',', GalleryMedia::VIDEO_MIME_TYPES)],
                ])
                ->onlyOnForms(),

            // Shows what the url turned out to be, disabled rather than hidden since this is the only screen showing a media and the property has no setter
            ChoiceField::new('mediaType')
                ->setLabel(t('label.gallery_media_type', [], 'gallery'))
                ->setTranslatableChoices(array_combine(
                    GalleryMedia::mediaTypes(),
                    array_map(static fn (string $type) => t('label.gallery_media_type_' . $type, [], 'gallery'), GalleryMedia::mediaTypes()),
                ))
                ->setFormTypeOption('disabled', true),

            IntegerField::new('position')
                ->setLabel(t('label.position', [], 'gallery')),
        ];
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
            'description' => t('label.description', [], 'gallery'),
        ];
    }
}
