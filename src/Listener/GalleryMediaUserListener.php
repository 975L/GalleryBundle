<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Listener;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\GalleryBundle\Entity\GalleryMedia;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;

// Mirrors UiBundle's BlockUserListener, separate as UiBundle cannot reference GalleryMedia; records the last editor, not the uploader
#[AsDoctrineListener(event: Events::prePersist)]
#[AsDoctrineListener(event: Events::preUpdate)]
class GalleryMediaUserListener
{
    public function __construct(private readonly Security $security)
    {
    }

    public function prePersist(PrePersistEventArgs $args): void
    {
        $this->assignUser($args->getObject());
    }

    // In preUpdate the changeset is already computed, so recomputeSingleEntityChangeSet() is needed or the user would be dropped
    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$this->assignUser($entity)) {
            return;
        }

        $entityManager = $args->getObjectManager();
        $entityManager->getUnitOfWork()->recomputeSingleEntityChangeSet(
            $entityManager->getClassMetadata($entity::class),
            $entity
        );
    }

    // Assigns the currently logged-in user to the entity, if any - returns whether it did
    private function assignUser(object $entity): bool
    {
        if (!$entity instanceof GalleryMedia) {
            return false;
        }

        $user = $this->security->getUser();
        if (!$user instanceof UserInterface) {
            return false;
        }

        $entity->setUser($user);

        return true;
    }
}
