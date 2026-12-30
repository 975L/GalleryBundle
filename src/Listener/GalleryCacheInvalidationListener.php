<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Listener;

use c975L\ConfigBundle\Entity\Config;
use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Routing\GalleryRoutePrefix;
use c975L\GalleryBundle\Service\GalleryBlockCacheInvalidator;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Events;

// Drops cached block renders when shown content changes, always after the flush so a rollback never empties the cache for nothing
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::preRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
class GalleryCacheInvalidationListener
{
    // Settings cached blocks depend on: four open or close automatic galleries, then the route prefix and the thumbnail class setting
    private const array CONFIG_SLUGS = [
        'gallery-latest-days',
        'gallery-latest-max',
        'gallery-print-enabled',
        'gallery-printable-max',
        GalleryRoutePrefix::SLUG,
        'gallery-thumbnail-whole',
    ];

    // The tag is dropped only after flush, not per row, since settings and galleries are saved in batches that may roll back
    private bool $stale = false;

    public function __construct(private readonly GalleryBlockCacheInvalidator $invalidator)
    {
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $this->invalidate($args->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $this->invalidate($args->getObject());
    }

    public function preRemove(PreRemoveEventArgs $args): void
    {
        $this->invalidate($args->getObject());
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if (!$this->stale) {
            return;
        }

        $this->stale = false;
        $this->invalidator->invalidateGalleries();
    }

    private function invalidate(object $entity): void
    {
        match (true) {
            $entity instanceof GalleryCategory,
            $entity instanceof GalleryMedia => $this->stale = true,
            $entity instanceof Config => $this->markIfGalleryConfig($entity),
            default => null,
        };
    }

    // Only the entries the blocks actually hang on, so saving an unrelated setting costs nothing
    private function markIfGalleryConfig(Config $config): void
    {
        if (in_array($config->getSlug(), self::CONFIG_SLUGS, true)) {
            $this->stale = true;
        }
    }
}
