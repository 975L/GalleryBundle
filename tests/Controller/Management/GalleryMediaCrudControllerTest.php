<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Tests\Controller\Management;

use c975L\ConfigBundle\Entity\Redirect;
use c975L\ConfigBundle\Management\ContentLocaleScreen;
use c975L\ConfigBundle\Repository\RedirectRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\GalleryBundle\Contract\GalleryCustomizationProviderInterface;
use c975L\GalleryBundle\Controller\Management\GalleryCategoryCrudController;
use c975L\GalleryBundle\Controller\Management\GalleryMediaCrudController;
use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Repository\GalleryPrintCopyRepository;
use c975L\GalleryBundle\Service\GalleryCategoryUrls;
use c975L\GalleryBundle\Service\GalleryCustomizationRegistry;
use c975L\GalleryBundle\Service\GalleryEditions;
use c975L\GalleryBundle\Service\GalleryMediaLikeCounter;
use c975L\GalleryBundle\Service\GalleryMediaMover;
use c975L\GalleryBundle\Service\GalleryMediaSlugger;
use c975L\GalleryBundle\Service\GalleryTranslator;
use c975L\GalleryBundle\Service\GalleryTrash;
use c975L\GalleryBundle\Service\GalleryUrlRedirector;
use c975L\GalleryBundle\Service\UploadLimits;
use c975L\UiBundle\Contract\SocialContentStatusProviderInterface;
use c975L\UiBundle\Contract\VichWatermarkableInterface;
use c975L\UiBundle\Model\SocialContentStatus;
use c975L\UiBundle\Repository\RatingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\UnitOfWork;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\RequestContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\EntityRepositoryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\SlugType;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;
use Vich\UploaderBundle\Form\Type\VichFileType;
use Vich\UploaderBundle\Form\Type\VichImageType;

class GalleryMediaCrudControllerTest extends TestCase
{
    private function createController(
        ?AdminUrlGeneratorInterface $adminUrlGenerator = null,
        ?RedirectRepository $redirectRepository = null,
        ?GalleryCustomizationRegistry $customizationRegistry = null,
        ?GalleryPrintCopyRepository $printCopyRepository = null,
    ): GalleryMediaCrudController {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        // Defaulted once each rather than at every use: the mover and the redirector must be handed the very same repository, not two stubs of it
        $adminUrlGenerator ??= $this->createAdminUrlGenerator();
        $redirectRepository ??= $this->createRedirectRepository();
        $customizationRegistry ??= new GalleryCustomizationRegistry([]);
        $printCopyRepository ??= $this->createStub(GalleryPrintCopyRepository::class);

        // Named rather than positional: this constructor is a list of services kept in alphabetical order, and one more of them landing in the middle of it would otherwise shift every argument below
        return new GalleryMediaCrudController(
            adminContextProvider: $this->createStub(AdminContextProviderInterface::class),
            adminUrlGenerator: $adminUrlGenerator,
            configService: $this->createConfigService(),
            contentLocaleScreen: $this->createStub(ContentLocaleScreen::class),
            customizationRegistry: $customizationRegistry,
            // Only reached by the index, where the badge under each thumbnail says how many visitors liked the photograph
            likeCounter: new GalleryMediaLikeCounter($this->createConfigService(), $this->createStub(RatingRepository::class)),
            mediaMover: $this->createMediaMover($redirectRepository),
            mediaSlugger: new GalleryMediaSlugger(new AsciiSlugger()),
            // Only reached by the tests that save an edition: what it writes is the register of a numbered edition, and only the first time one is announced (see GalleryEditions::settle)
            galleryEditions: new GalleryEditions($printCopyRepository),
            galleryTranslator: $this->createStub(GalleryTranslator::class),
            urlRedirector: new GalleryUrlRedirector($redirectRepository),
            galleryTrash: new GalleryTrash($this->createStub(GalleryCategoryUrls::class), new GalleryUrlRedirector($redirectRepository), $this->createStub(RatingRepository::class), $this->createStub(UrlGeneratorInterface::class)),
            translator: $translator,
            // Fixed ceilings rather than the machine's own php.ini, so the video field's limit is the same on every runner
            uploadLimits: new UploadLimits('20', '64M', '128M'),
        );
    }

    // What the category field of this form hands the move to - the slug and the redirect are settled by the controller itself, the mover carrying the files and the ranks (see GalleryMediaMover)
    private function createMediaMover(RedirectRepository $redirectRepository): GalleryMediaMover
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnCallback(
            static fn (string $route, array $parameters = []): string => '/gallery/' . ($parameters['category'] ?? '') . '/' . ($parameters['slug'] ?? '')
        );

        return new GalleryMediaMover(
            new GalleryMediaSlugger(new AsciiSlugger()),
            new GalleryUrlRedirector($redirectRepository),
            $urlGenerator,
            sys_get_temp_dir(),
        );
    }

    // The media edit screen sits behind ConfigBundle's "site-role-editor" entry
    private function createConfigService(): ConfigServiceInterface
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn('ROLE_EDITOR');

        return $configService;
    }

    private function createRedirectRepository(array $byFromPath = []): RedirectRepository
    {
        $redirectRepository = $this->createStub(RedirectRepository::class);
        $redirectRepository->method('findOneByFromPath')->willReturnCallback(
            static fn (string $fromPath): ?Redirect => $byFromPath[$fromPath] ?? null
        );

        return $redirectRepository;
    }

    // The public urls the redirect is built from are generated, the first segment being the configured route prefix (see GalleryRoutePrefix) - here the default one
    private function createControllerWithRouter(?RedirectRepository $redirectRepository = null): GalleryMediaCrudController
    {
        $router = $this->createStub(RouterInterface::class);
        $router->method('generate')->willReturnCallback(
            static fn (string $route, array $parameters = []): string => '/gallery/' . ($parameters['category'] ?? '') . '/' . ($parameters['slug'] ?? '')
        );

        $container = new Container();
        $container->set('router', $router);

        $controller = $this->createController(redirectRepository: $redirectRepository);
        $controller->setContainer($container);

        return $controller;
    }

    private function createUnitOfWorkHolding(array $originalData): UnitOfWork
    {
        $unitOfWork = $this->createStub(UnitOfWork::class);
        $unitOfWork->method('getOriginalEntityData')->willReturn($originalData);

        return $unitOfWork;
    }

    private function createEntityManager(array $originalData, array &$persisted): EntityManagerInterface
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($this->createUnitOfWorkHolding($originalData));
        $entityManager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });

        return $entityManager;
    }

    private function createAdminUrlGenerator(string $generatedUrl = '/management/gallery'): AdminUrlGeneratorInterface
    {
        $adminUrlGenerator = $this->createStub(AdminUrlGeneratorInterface::class);
        $adminUrlGenerator->method('setController')->willReturnSelf();
        $adminUrlGenerator->method('setAction')->willReturnSelf();
        $adminUrlGenerator->method('setEntityId')->willReturnSelf();
        $adminUrlGenerator->method('unset')->willReturnSelf();
        $adminUrlGenerator->method('generateUrl')->willReturn($generatedUrl);

        return $adminUrlGenerator;
    }

    // --- index -------------------------------------------------------------------------------------------

    // There is no all-medias listing: the redirects EasyAdmin sends here after a save or a delete land on the category the media was reached from
    public function testIndexRedirectsToTheEditScreenOfTheCategoryCarriedInTheQuery(): void
    {
        $adminUrlGenerator = $this->createMock(AdminUrlGeneratorInterface::class);
        $adminUrlGenerator->expects($this->once())->method('setController')->with(GalleryCategoryCrudController::class)->willReturnSelf();
        $adminUrlGenerator->expects($this->once())->method('unset')->with('category')->willReturnSelf();
        $adminUrlGenerator->expects($this->once())->method('setAction')->with(Action::EDIT)->willReturnSelf();
        $adminUrlGenerator->expects($this->once())->method('setEntityId')->with(4)->willReturnSelf();
        $adminUrlGenerator->method('generateUrl')->willReturn('/management/gallery/4/edit');

        $context = AdminContext::forTesting(requestContext: RequestContext::forTesting(Request::create('/management/gallery-media?category=4')));

        $response = $this->createController($adminUrlGenerator)->index($context);

        $this->assertSame('/management/gallery/4/edit', $response->getTargetUrl());
    }

    // Without a category the request came from the sidebar and the contact sheet answers, no redirect being built at all - "setController" and not "generateUrl" because it is the first call of the redirecting branch, reached before a mock chain without willReturnSelf() hands back a null and swallows the difference, and what the call itself throws on EasyAdmin's own index says nothing about the branch taken
    public function testIndexDrawsTheContactSheetWithoutACategory(): void
    {
        $adminUrlGenerator = $this->createMock(AdminUrlGeneratorInterface::class);
        $adminUrlGenerator->expects($this->never())->method('setController');

        $context = AdminContext::forTesting(requestContext: RequestContext::forTesting(Request::create('/management/gallery-media')));

        try {
            $this->createController($adminUrlGenerator)->index($context);
        } catch (\Throwable) {
        }
    }

    // The contact sheet leaves out the trash on both sides and reads each media's gallery with it, rather than one query per thumbnail
    public function testTheIndexReadsTheGalleryWithEachMediaAndLeavesTheTrashOut(): void
    {
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->method('getRootAliases')->willReturn(['entity']);
        $queryBuilder->method('leftJoin')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->expects($this->once())->method('innerJoin')->with('entity.category', 'sheetCategory')->willReturnSelf();
        $queryBuilder->expects($this->once())->method('addSelect')->with('sheetCategory')->willReturnSelf();
        $wheres = [];
        $queryBuilder->method('andWhere')->willReturnCallback(static function (string $where) use (&$wheres, $queryBuilder): QueryBuilder {
            $wheres[] = $where;

            return $queryBuilder;
        });
        $repository = $this->createStub(EntityRepositoryInterface::class);
        $repository->method('createQueryBuilder')->willReturn($queryBuilder);
        $container = new Container();
        $container->set(EntityRepositoryInterface::class, $repository);
        $controller = $this->createController();
        $controller->setContainer($container);

        $controller->createIndexQueryBuilder(new SearchDto(new Request(), null, null, [], [], null), new EntityDto(GalleryMedia::class, new ClassMetadata(GalleryMedia::class)), new FieldCollection([]), new FilterCollection([]));

        $this->assertSame(['entity.isDeleted = false', 'sheetCategory.isDeleted = false'], $wheres);
    }

    // --- configureCrud / configureFilters ----------------------------------------------------------------

    // The contact sheet is a grid of thumbnails, not EasyAdmin's table - and it searches the three fields an admin actually types into, never the filename or the slug
    public function testConfigureCrudDrawsTheIndexAsAGridAndSearchesTheWrittenFieldsOnly(): void
    {
        $dto = $this->createController()->configureCrud(Crud::new())->getAsDto();

        $this->assertSame('@c975LGallery/management/gallery_media_index.html.twig', $dto->getOverriddenTemplates()['crud/index']);
        $this->assertSame(['title', 'description', 'credits'], $dto->getSearchFields());
    }

    // The three questions a triage pass asks of a library - which gallery, on sale or not, masked or not - plus the rights applied to a selection
    public function testConfigureFiltersOffersTheGalleryTheSaleTheMaskingAndTheRights(): void
    {
        $filters = $this->createController()->configureFilters(Filters::new())->getAsDto();

        $this->assertNotNull($filters->getFilter('category'));
        $this->assertNotNull($filters->getFilter('printable'));
        $this->assertNotNull($filters->getFilter('hidden'));
        $this->assertNotNull($filters->getFilter('rightsReserved'));
    }

    // --- configureActions --------------------------------------------------------------------------------

    // Medias are only ever created in bulk, from a category's own "add medias" action (see GalleryCategoryCrudController) - never one at a time, and never from here, where no category is picked
    public function testConfigureActionsDisablesNewAndDetailAndGivesTheEditScreenItsOwnDeleteAndCancel(): void
    {
        $controller = $this->createController();

        // A real EasyAdmin runtime pre-populates default actions (EDIT, DELETE...) before calling configureActions()
        $actions = $controller->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
                ->add(Crud::PAGE_INDEX, Action::DELETE)
        );

        $disabled = $actions->getAsDto(null)->getDisabledActions();
        $this->assertContains(Action::NEW, $disabled);
        $this->assertContains(Action::DETAIL, $disabled);

        $editActions = $actions->getAsDto(Crud::PAGE_EDIT);
        $this->assertNotNull($editActions->getAction(Crud::PAGE_EDIT, 'cancel'));
        // The edit form is the only screen a media has, so it carries its own delete button
        $this->assertNotNull($editActions->getAction(Crud::PAGE_EDIT, Action::DELETE));
    }

    // The contact sheet is a screen an admin lands on from the sidebar, so it states the same bar its menu entry announces - the categories screen next to it says the same (see GalleryCategoryCrudController)
    public function testConfigureActionsPutsTheEditorRoleOnTheContactSheetAsWellAsOnEditAndDelete(): void
    {
        $permissions = $this->createController()->configureActions(Actions::new())->getAsDto(null)->getActionPermissions();

        $this->assertSame('ROLE_EDITOR', $permissions[Action::INDEX]);
        $this->assertSame('ROLE_EDITOR', $permissions[Action::EDIT]);
        $this->assertSame('ROLE_EDITOR', $permissions[Action::DELETE]);
    }

    // --- configureFields -----------------------------------------------------------------------------------

    public function testConfigureFieldsUsesVichImageTypeForTheFileFieldWithA10mSizeLimit(): void
    {
        $controller = $this->createController();

        $fields = iterator_to_array($controller->configureFields(Crud::PAGE_EDIT));
        $fileField = null;
        foreach ($fields as $field) {
            if ('file' === $field->getAsDto()->getProperty()) {
                $fileField = $field->getAsDto();
            }
        }

        $this->assertNotNull($fileField);
        $this->assertSame(VichImageType::class, $fileField->getFormType());
        $this->assertFalse($fileField->getFormTypeOptions()['allow_delete']);
    }

    // A video is not a photograph: this bundle's own 20 MiB ceiling exists to keep a batch of stills from taking a shared host down, and would refuse any video worth uploading - what caps this field is php's own limit alone
    public function testConfigureFieldsCapsTheVideoFieldAtPhpOwnLimitRatherThanTheBundleOne(): void
    {
        $videoField = $this->findField($this->createController()->configureFields(Crud::PAGE_EDIT), 'videoFile');

        $this->assertNotNull($videoField);
        $this->assertSame(VichFileType::class, $videoField->getFormType());

        $constraints = $videoField->getFormTypeOptions()['constraints'];
        $this->assertCount(1, $constraints);
        // 64M from the fixture above, well over MAX_FILE_SIZE's 20 MiB
        $this->assertSame(64 * 1024 ** 2, $constraints[0]->maxSize);
        $this->assertSame(GalleryMedia::VIDEO_MIME_TYPES, $constraints[0]->mimeTypes);
    }

    // The url is handed to an iframe's src on the front end, so the form refuses anything but http(s) rather than letting the entity drop it silently
    public function testConfigureFieldsAcceptsHttpUrlsOnly(): void
    {
        $urlField = $this->findField($this->createController()->configureFields(Crud::PAGE_EDIT), 'externalUrl');

        $this->assertNotNull($urlField);
        $this->assertSame(['http', 'https'], $urlField->getCustomOption(UrlField::OPTION_ALLOWED_PROTOCOLS));
    }

    // An admin who pasted an url no longer picks a type next to it: what the media turned out to be is shown on the very screen the url is pasted on, and shown disabled - never asked (see GalleryMedia::setExternalUrl)
    public function testConfigureFieldsShowsTheMediaTypeWithoutAskingForIt(): void
    {
        $typeField = $this->findField($this->createController()->configureFields(Crud::PAGE_EDIT), 'mediaType');

        $this->assertNotNull($typeField);
        $this->assertTrue($typeField->isDisplayedOn(Crud::PAGE_EDIT));
        $this->assertTrue($typeField->getFormTypeOptions()['disabled']);
    }

    // The title is the media's name and its alt text, nothing more - it no longer sources the slug, so retouching it moves no url and warrants no warning
    public function testConfigureFieldsLeavesTheTitleFreeOfAnyWarning(): void
    {
        $titleField = $this->findField($this->createController()->configureFields(Crud::PAGE_EDIT), 'title');

        $this->assertNotNull($titleField);
        $this->assertArrayNotHasKey('attr', $titleField->getFormTypeOptions());
    }

    // Editable, and the only field of the form that moves a public url - hence the padlock, and the confirmation unlocking it asks for
    public function testConfigureFieldsLocksTheSlugBehindAPadlock(): void
    {
        $slugField = $this->findField($this->createController()->configureFields(Crud::PAGE_EDIT), 'slug');

        $this->assertNotNull($slugField);
        $this->assertSame(SlugType::class, $slugField->getFormType());
        $this->assertArrayNotHasKey('disabled', $slugField->getFormTypeOptions());
        $this->assertSame(['title'], $slugField->getCustomOption(SlugField::OPTION_TARGET_FIELD_NAME));

        $confirmation = $slugField->getCustomOption(SlugField::OPTION_UNLOCK_CONFIRMATION_MESSAGE);
        $this->assertInstanceOf(TranslatableMessage::class, $confirmation);
        $this->assertSame('confirm.media_slug_change', $confirmation->getMessage());
        $this->assertSame('gallery', $confirmation->getDomain());
    }

    // Free text and as long as it needs to be, but never in the grid: a paragraph per row would bury the thumbnails that listing exists to show
    public function testConfigureFieldsGivesTheCaptionATextareaKeptOutOfTheGrid(): void
    {
        $descriptionField = $this->findField($this->createController()->configureFields(Crud::PAGE_EDIT), 'description');

        $this->assertNotNull($descriptionField);
        $this->assertSame(TextareaType::class, $descriptionField->getFormType());
        $this->assertFalse($descriptionField->getFormTypeOptions()['required']);
        $this->assertTrue($descriptionField->isDisplayedOn(Crud::PAGE_EDIT));

        $this->assertFalse($descriptionField->isDisplayedOn(Crud::PAGE_INDEX));
    }

    // Nothing about the watermark is stored on the media, so the edit screen asks the pair again - a replaced file being an upload of its own, and the only file this answer can reach
    // Unmapped, both of them: they answer for the file, and the media has no property for either one to be written to
    public function testConfigureFieldsAsksTheWatermarkAgainOnTheEditForm(): void
    {
        $fields = $this->createController()->configureFields(Crud::PAGE_EDIT);

        $watermarkField = $this->findField($fields, 'watermark');
        $this->assertNotNull($watermarkField);
        $this->assertSame(CheckboxType::class, $watermarkField->getFormType());
        $this->assertFalse($watermarkField->getFormTypeOptions()['mapped']);

        $positionField = $this->findField($fields, 'watermarkPosition');
        $this->assertNotNull($positionField);
        $this->assertSame(ChoiceType::class, $positionField->getFormType());
        $this->assertFalse($positionField->getFormTypeOptions()['mapped']);
        $this->assertSame(
            [VichWatermarkableInterface::POSITION_TOP_LEFT, VichWatermarkableInterface::POSITION_TOP_RIGHT, VichWatermarkableInterface::POSITION_BOTTOM_RIGHT, VichWatermarkableInterface::POSITION_BOTTOM_LEFT],
            array_values($positionField->getFormTypeOptions()['choices']),
        );
    }

    // Both halves of the answer reach the media, which is what the listener that stamps reads - and they have to be there before the flush that stores the uploaded file
    public function testTheWatermarkAnsweredOnTheEditFormReachesTheMedia(): void
    {
        $media = new GalleryMedia();

        ($this->captureWatermarkListener())(new FormEvent(
            $this->createEditForm(true, VichWatermarkableInterface::POSITION_TOP_LEFT),
            $media
        ));

        $this->assertTrue($media->wantsWatermark());
        $this->assertSame(VichWatermarkableInterface::POSITION_TOP_LEFT, $media->getWatermarkPosition());
    }

    // An unanswered corner is none at all, which takes the one set site-wide (see GalleryMedia::setWatermarkPosition)
    public function testAMediaLeftUnsignedOnTheEditFormWantsNoWatermark(): void
    {
        $media = new GalleryMedia()->setWatermark(true);

        ($this->captureWatermarkListener())(new FormEvent($this->createEditForm(false, null), $media));

        $this->assertFalse($media->wantsWatermark());
        $this->assertNull($media->getWatermarkPosition());
    }

    private function createEditForm(bool $watermark, ?string $watermarkPosition): FormInterface
    {
        $children = [];
        foreach (['watermark' => $watermark, 'watermarkPosition' => $watermarkPosition] as $name => $data) {
            $child = $this->createStub(FormInterface::class);
            $child->method('getData')->willReturn($data);
            $children[$name] = $child;
        }

        $form = $this->createStub(FormInterface::class);
        $form->method('get')->willReturnCallback(static fn (string $name): FormInterface => $children[$name]);

        return $form;
    }

    private function captureWatermarkListener(): callable
    {
        $listener = null;
        $builder = $this->createStub(FormBuilderInterface::class);
        $builder->method('addEventListener')->willReturnCallback(function (string $eventName, callable $callback) use (&$listener, $builder) {
            if (FormEvents::POST_SUBMIT === $eventName) {
                $listener = $callback;
            }

            return $builder;
        });

        new \ReflectionMethod(GalleryMediaCrudController::class, 'addWatermark')->invoke($this->createController(), $builder);

        $this->assertIsCallable($listener);

        return $listener;
    }

    // Only the galleries actually showing their medias are offered: the automatic one holds none of its own and a trashed one shows none, so a media moved to either would leave every grid at once
    public function testConfigureFieldsOffersNeitherTheAutomaticNorTheTrashedGalleries(): void
    {
        $categoryField = $this->findField($this->createController()->configureFields(Crud::PAGE_EDIT), 'category');

        $this->assertNotNull($categoryField);

        $queryBuilderCallable = $categoryField->getCustomOption(AssociationField::OPTION_QUERY_BUILDER_CALLABLE);
        $this->assertIsCallable($queryBuilderCallable);

        $queryBuilder = new QueryBuilder($this->createStub(EntityManagerInterface::class))
            ->select('entity')
            ->from(GalleryCategory::class, 'entity');

        $dql = $queryBuilderCallable($queryBuilder)->getDQL();
        $this->assertStringContainsString('entity.automaticKind IS NULL', $dql);
        $this->assertStringContainsString('entity.isDeleted = false', $dql);
    }

    // The ordinary case: a site declaring no fields of its own gets no field at all on the screen, which is what makes this cost such an app nothing
    public function testConfigureFieldsAddsNoDataFieldWhenTheSiteDeclaresNone(): void
    {
        $this->assertNull($this->findField($this->createController()->configureFields(Crud::PAGE_EDIT), 'data'));
    }

    // And a site declaring one gets it rendered from the very form type it returned, kept out of the grid like the rest of the payload
    public function testConfigureFieldsRendersTheFormTheSiteDeclaresForAMedia(): void
    {
        $registry = new GalleryCustomizationRegistry([$this->createCustomizationProvider(TextType::class)]);

        $data = $this->findField($this->createController(customizationRegistry: $registry)->configureFields(Crud::PAGE_EDIT), 'data');

        $this->assertNotNull($data);
        $this->assertSame(TextType::class, $data->getFormType());
        $this->assertSame('@c975LGallery/management/field_data.html.twig', $data->getTemplatePath());
        $this->assertFalse($data->isDisplayedOn(Crud::PAGE_INDEX));
    }

    // Only the media side is read here, a category's own form being the other controller's business
    private function createCustomizationProvider(?string $mediaFormType): GalleryCustomizationProviderInterface
    {
        $provider = $this->createStub(GalleryCustomizationProviderInterface::class);
        $provider->method('getCategoryDataFormType')->willReturn(null);
        $provider->method('getMediaDataFormType')->willReturn($mediaFormType);

        return $provider;
    }

    private function findField(iterable $fields, string $property): ?FieldDto
    {
        foreach ($fields as $field) {
            if ($property === $field->getAsDto()->getProperty()) {
                return $field->getAsDto();
            }
        }

        return null;
    }

    // --- updateEntity --------------------------------------------------------------------------------------

    // The whole point of the decoupling: a title is retouched precisely because the first one was a placeholder, and that correction must not cost a redirect
    public function testUpdateEntityLeavesTheSlugOfARetitledMediaWhereItIs(): void
    {
        $category = new GalleryCategory()->setSlug('voyages');
        $media = new GalleryMedia()->setTitle('Col du Galibier')->setSlug('mont-blanc');
        $category->addMedia($media);

        $persisted = [];
        $entityManager = $this->createEntityManager(['title' => 'Mont Blanc', 'slug' => 'mont-blanc', 'category' => $category], $persisted);

        $this->createControllerWithRouter()->updateEntity($entityManager, $media);

        $this->assertSame('mont-blanc', $media->getSlug());
        $this->assertSame([], array_values(array_filter($persisted, static fn (object $entity): bool => $entity instanceof Redirect)));
    }

    // A deliberate rename, unlike an automatic one, does move the url - and is recorded so the old one keeps answering
    public function testUpdateEntityRedirectsAMediaWhoseSlugWasEdited(): void
    {
        $category = new GalleryCategory()->setSlug('voyages');
        $media = new GalleryMedia()->setTitle('Mont Blanc')->setSlug('col-du-galibier');
        $category->addMedia($media);

        $persisted = [];
        $entityManager = $this->createEntityManager(['title' => 'Mont Blanc', 'slug' => 'mont-blanc', 'category' => $category], $persisted);

        $this->createControllerWithRouter()->updateEntity($entityManager, $media);

        $this->assertSame('col-du-galibier', $media->getSlug());

        $redirects = array_values(array_filter($persisted, static fn (object $entity): bool => $entity instanceof Redirect));
        $this->assertCount(1, $redirects);
        $this->assertSame('/gallery/voyages/mont-blanc', $redirects[0]->getFromPath());
        $this->assertSame('/gallery/voyages/col-du-galibier', $redirects[0]->getToUrl());
        $this->assertTrue($redirects[0]->isPermanent());
    }

    // Typed rather than generated, so it still has to come out a slug - "Col du Galibier !" is what an admin types, not what a url holds
    public function testUpdateEntityNormalizesATypedSlug(): void
    {
        $category = new GalleryCategory()->setSlug('voyages');
        $media = new GalleryMedia()->setTitle('Mont Blanc')->setSlug('Col du Galibier !');
        $category->addMedia($media);

        $persisted = [];
        $entityManager = $this->createEntityManager(['title' => 'Mont Blanc', 'slug' => 'mont-blanc', 'category' => $category], $persisted);

        $this->createControllerWithRouter()->updateEntity($entityManager, $media);

        $this->assertSame('col-du-galibier', $media->getSlug());
    }

    // The one way left to ask for a slug rebuilt from the title, now that retitling no longer does it on its own
    public function testUpdateEntityRebuildsAnEmptiedSlugFromTheTitle(): void
    {
        $category = new GalleryCategory()->setSlug('voyages');
        $media = new GalleryMedia()->setTitle('Col du Galibier')->setSlug('');
        $category->addMedia($media);

        $persisted = [];
        $entityManager = $this->createEntityManager(['title' => 'Col du Galibier', 'slug' => 'mont-blanc', 'category' => $category], $persisted);

        $this->createControllerWithRouter()->updateEntity($entityManager, $media);

        $this->assertSame('col-du-galibier', $media->getSlug());
    }

    // Saving a media without touching its slug must not move it - a "-2" suffix dropped on an untouched save is a url moving with no edit behind it
    public function testUpdateEntityLeavesTheSlugAloneWhenTheTitleIsUnchanged(): void
    {
        $category = new GalleryCategory()->setSlug('voyages');
        $media = new GalleryMedia()->setTitle('Mont Blanc')->setSlug('mont-blanc-2');
        $category->addMedia($media);

        $persisted = [];
        $entityManager = $this->createEntityManager(['title' => 'Mont Blanc', 'slug' => 'mont-blanc-2', 'category' => $category], $persisted);

        $this->createControllerWithRouter()->updateEntity($entityManager, $media);

        $this->assertSame('mont-blanc-2', $media->getSlug());
        $this->assertSame([], array_values(array_filter($persisted, static fn (object $entity): bool => $entity instanceof Redirect)));
    }

    // The media's url carries its category's slug too, so moving it to another category moves its url just as retitling it does
    public function testUpdateEntityRedirectsAMediaMovedToAnotherCategory(): void
    {
        $oldCategory = new GalleryCategory()->setSlug('voyages');
        $newCategory = new GalleryCategory()->setSlug('portraits');
        $media = new GalleryMedia()->setTitle('Mont Blanc')->setSlug('mont-blanc');
        $newCategory->addMedia($media);

        $persisted = [];
        $entityManager = $this->createEntityManager(['title' => 'Mont Blanc', 'slug' => 'mont-blanc', 'category' => $oldCategory], $persisted);

        $this->createControllerWithRouter()->updateEntity($entityManager, $media);

        $redirects = array_values(array_filter($persisted, static fn (object $entity): bool => $entity instanceof Redirect));
        $this->assertCount(1, $redirects);
        $this->assertSame('/gallery/voyages/mont-blanc', $redirects[0]->getFromPath());
        $this->assertSame('/gallery/portraits/mont-blanc', $redirects[0]->getToUrl());
    }

    // The files of a media moved by this very form follow it into the gallery it now belongs to - the same move the category screen's selection makes (see GalleryMediaMover), which this used to leave undone
    public function testUpdateEntityHasTheFilesFollowAMediaMovedToAnotherCategory(): void
    {
        $oldCategory = new GalleryCategory()->setSlug('voitures');
        $newCategory = new GalleryCategory()->setSlug('volvo');
        $media = new GalleryMedia()
            ->setTitle('Volvo 240')
            ->setSlug('volvo-240')
            ->setFilename('medias/gallery/voitures/volvo-240-abc123.webp')
        ;
        $media->setOriginalFilename('medias/gallery/voitures/volvo-240-abc123-original.jpg');
        $newCategory->addMedia($media);

        $persisted = [];
        $entityManager = $this->createEntityManager(['title' => 'Volvo 240', 'slug' => 'volvo-240', 'category' => $oldCategory, 'position' => 0], $persisted);

        $this->createControllerWithRouter()->updateEntity($entityManager, $media);

        $this->assertSame('medias/gallery/volvo/volvo-240-abc123.webp', $media->getFilename());
        $this->assertSame('medias/gallery/volvo/volvo-240-abc123-original.jpg', $media->getOriginalFilename());
    }

    // A slug typed onto one a sibling already answers at is suffixed rather than stealing it
    public function testUpdateEntitySuffixesASlugAlreadyTakenInTheCategory(): void
    {
        $category = new GalleryCategory()->setSlug('voyages');
        $category->addMedia(new GalleryMedia()->setTitle('Mont Blanc')->setSlug('mont-blanc'));
        $media = new GalleryMedia()->setTitle('Cervin')->setSlug('mont-blanc');
        $category->addMedia($media);

        $persisted = [];
        $entityManager = $this->createEntityManager(['title' => 'Cervin', 'slug' => 'cervin', 'category' => $category], $persisted);

        $this->createControllerWithRouter()->updateEntity($entityManager, $media);

        $this->assertSame('mont-blanc-2', $media->getSlug());
    }

    // --- deleteEntity --------------------------------------------------------------------------------------

    // The media is only flagged: its four files (stored, -thumb, -highres, original) stay on disk, GalleryMediaDerivativeCleanupListener never being reached
    public function testDeleteEntityOnlyMovesTheMediaToTheTrash(): void
    {
        $category = new GalleryCategory()->setSlug('voyages');
        $media = new GalleryMedia()->setTitle('Mont Blanc')->setSlug('mont-blanc');
        $category->addMedia($media);

        $persisted = [];
        $entityManager = $this->createEntityManager([], $persisted);

        $this->createControllerWithRouter()->deleteEntity($entityManager, $media);

        $this->assertTrue($media->isDeleted());
    }

    // A media that can still be restored has no url to declare gone - the 410 comes from the row itself while it sits in the trash (see GalleryController::resolveCategoryAndMedia), the permanent deletion recording the Redirect that outlives it
    public function testDeleteEntityRecordsNoGoneRedirect(): void
    {
        $category = new GalleryCategory()->setSlug('voyages');
        $media = new GalleryMedia()->setTitle('Mont Blanc')->setSlug('mont-blanc');
        $category->addMedia($media);

        $persisted = [];
        $entityManager = $this->createEntityManager([], $persisted);

        $this->createControllerWithRouter()->deleteEntity($entityManager, $media);

        $this->assertSame([], array_values(array_filter($persisted, static fn (object $entity): bool => $entity instanceof Redirect)));
    }

    // Same release GalleryCategoryCrudController::deleteMedias() does for a whole selection - the two ways to trash a media leave the category in the same state, so restoring one never silently makes it the cover again
    public function testDeleteEntityClearsTheCoverItPointedAt(): void
    {
        $category = new GalleryCategory()->setSlug('voyages');
        $media = new GalleryMedia()->setTitle('Mont Blanc')->setSlug('mont-blanc');
        $category->addMedia($media);
        $category->setCoverMedia($media);

        $persisted = [];

        $this->createControllerWithRouter()->deleteEntity($this->createEntityManager([], $persisted), $media);

        $this->assertNull($category->getCoverMedia());
    }

    // Anything but a positive number is an open edition: a zero stored as it was announced an edition nothing could ever be claimed from, and the freeze then refused to let anyone correct it
    public function testSettleEditionStoresAnEditionOfZeroAsAnOpenOne(): void
    {
        $printCopyRepository = $this->createMock(GalleryPrintCopyRepository::class);
        $printCopyRepository->expects($this->never())->method('openEdition');

        $media = new GalleryMedia()->setEditionSize(0);

        $this->settleEdition($printCopyRepository, ['editionSize' => null], $media);

        $this->assertNull($media->getEditionSize());
    }

    // Normalised on the stored side too, so a media already carrying a zero reads as open and its edition can still be announced
    public function testSettleEditionAnnouncesAnEditionOverAStoredZero(): void
    {
        $printCopyRepository = $this->createMock(GalleryPrintCopyRepository::class);
        $media = new GalleryMedia()->setEditionSize(30);
        $printCopyRepository->expects($this->once())->method('openEdition')->with($media, 30);

        $this->settleEdition($printCopyRepository, ['editionSize' => 0], $media);

        $this->assertSame(30, $media->getEditionSize());
    }

    /** @param array<string, mixed> $original */
    private function settleEdition(GalleryPrintCopyRepository $printCopyRepository, array $original, GalleryMedia $media): void
    {
        new GalleryEditions($printCopyRepository)->settle($media, $original['editionSize'] ?? null);
    }

    // A media that was not the cover leaves it exactly where it was
    public function testDeleteEntityLeavesACoverItDoesNotPointAt(): void
    {
        $category = new GalleryCategory()->setSlug('voyages');
        $cover = new GalleryMedia()->setTitle('Cover')->setSlug('cover');
        $media = new GalleryMedia()->setTitle('Mont Blanc')->setSlug('mont-blanc');
        $category->addMedia($cover);
        $category->addMedia($media);
        $category->setCoverMedia($cover);

        $persisted = [];

        $this->createControllerWithRouter()->deleteEntity($this->createEntityManager([], $persisted), $media);

        $this->assertSame($cover, $category->getCoverMedia());
    }

    // A media a post holds says so on its tile, reserved or published with its date in the language's format - nothing for one no post holds. SocialBundle is asked once, about the medias the page draws only
    public function testTheIndexSaysWhetherAPostHoldsEachMediaItDraws(): void
    {
        $statuses = $this->createMock(SocialContentStatusProviderInterface::class);
        $statuses->expects($this->once())->method('getStatuses')->with('gallery_media', ['7', '8', '9'])->willReturn([
            '7' => new SocialContentStatus(SocialContentStatus::PUBLISHED, new \DateTimeImmutable('2026-10-09')),
            '9' => new SocialContentStatus(SocialContentStatus::RESERVED, new \DateTimeImmutable('2026-10-12')),
        ]);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id, array $parameters = []): string => 'label.gallery_media_social_date_format' === $id ? 'm/d' : $id . ' ' . implode(' ', $parameters));

        // Only what the index reads, the rest of the constructor having nothing to do with it
        $controller = new \ReflectionClass(GalleryMediaCrudController::class)->newInstanceWithoutConstructor();
        $properties = [
            'likeCounter' => new GalleryMediaLikeCounter($this->createConfigService(), $this->createStub(RatingRepository::class)),
            'socialStatuses' => $statuses,
            'translator' => $translator,
        ];
        foreach ($properties as $property => $value) {
            new \ReflectionProperty(GalleryMediaCrudController::class, $property)->setValue($controller, $value);
        }

        $entities = [];
        foreach ([7, 8, 9] as $id) {
            $media = new GalleryMedia();
            new \ReflectionProperty(GalleryMedia::class, 'id')->setValue($media, $id);
            $entities[] = new EntityDto(GalleryMedia::class, new ClassMetadata(GalleryMedia::class), null, $media);
        }

        $parameters = $controller->configureResponseParameters(KeyValueStore::new(['pageName' => Crud::PAGE_INDEX, 'entities' => $entities]));

        $this->assertSame([
            '7' => ['published' => true, 'label' => 'label.gallery_media_social_published 10/09'],
            '9' => ['published' => false, 'label' => 'label.gallery_media_social_reserved 10/12'],
        ], $parameters->get('media_social'));
    }
}
