<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Twig\Extension;

use c975L\GalleryBundle\Controller\Management\GalleryCategoryCrudController;
use c975L\GalleryBundle\Controller\Management\GalleryMediaCrudController;
use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Twig\Attribute\AsTwigFunction;

// Points the public edit button at the gallery or media shown, URL generated, role checked in templates
class GalleryEditUrlExtension
{
    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
    ) {
    }

    // A category's edit screen is the gallery itself: its heading blocks, its medias, their order and its cover (see GalleryCategoryCrudController)
    #[AsTwigFunction('gallery_category_edit_url')]
    public function getCategoryEditUrl(GalleryCategory $category): ?string
    {
        return $this->editUrl(GalleryCategoryCrudController::class, $category->getId());
    }

    // Carries the category so the media CRUD returns to the gallery after save, delete or cancel
    #[AsTwigFunction('gallery_media_edit_url')]
    public function getMediaEditUrl(GalleryMedia $media): ?string
    {
        return $this->editUrl(GalleryMediaCrudController::class, $media->getId(), ['category' => $media->getCategory()?->getId()]);
    }

    // Null without id or when EasyAdmin url generation throws due to an emptied route cache, sparing the public page
    private function editUrl(string $crudControllerFqcn, ?int $entityId, array $parameters = []): ?string
    {
        if (null === $entityId) {
            return null;
        }

        $adminUrl = $this->adminUrlGenerator
            ->unsetAll()
            ->setController($crudControllerFqcn)
            ->setAction(Action::EDIT)
            ->setEntityId($entityId)
        ;

        foreach ($parameters as $name => $value) {
            if (null !== $value) {
                $adminUrl->set($name, $value);
            }
        }

        try {
            return $adminUrl->generateUrl();
        } catch (\Throwable) {
            return null;
        }
    }
}
