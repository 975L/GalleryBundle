<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Repository;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\GalleryBundle\Entity\GalleryPrintOrder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GalleryPrintOrder>
 */
class GalleryPrintOrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GalleryPrintOrder::class);
    }

    // What the back-office badge counts: the orders nobody has printed yet because they are waiting for a signature or because the lab said no
    public function countNeedingAttention(): int
    {
        return (int) $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->andWhere('o.state IN (:states)')
            ->setParameter('states', [GalleryPrintOrder::STATE_PENDING, GalleryPrintOrder::STATE_FAILED])
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    // The order a lab's callback is about - labs quote their own reference and know nothing of ours
    public function findByReference(string $provider, string $reference): ?GalleryPrintOrder
    {
        return $this->findOneBy(['provider' => $provider, 'reference' => $reference]);
    }

    // The print orders of that account's baskets, newest first - its part of the member's data export (see Management\AccountDataProvider)
    /** @return list<GalleryPrintOrder> */
    public function findForUser(UserInterface $user): array
    {
        return $this->createQueryBuilder('o')
            ->innerJoin('o.basket', 'b')
            ->andWhere('b.user = :user')
            ->setParameter('user', $user)
            ->orderBy('o.createdAt', \SortDirection::Descending)
            ->getQuery()
            ->getResult()
        ;
    }

    // Orders a lab is holding, for the nightly sync; an order without reference was never accepted and cannot be asked about
    /** @return list<GalleryPrintOrder> */
    public function findTracked(): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.state IN (:states)')
            ->andWhere('o.reference IS NOT NULL')
            ->setParameter('states', GalleryPrintOrder::STATES_HELD_BY_LAB)
            ->orderBy('o.sentAt', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;
    }

    // Moves a lab-held order and says if this call did it, the database locking so a replayed callback and cron send one letter
    public function claim(GalleryPrintOrder $order, string $state, ?\DateTimeImmutable $shippedAt): bool
    {
        return 0 < $this->createQueryBuilder('o')
            ->update()
            ->set('o.state', ':state')
            ->set('o.shippedAt', ':shippedAt')
            ->andWhere('o.id = :id')
            ->andWhere('o.state IN (:states)')
            ->setParameter('state', $state)
            ->setParameter('shippedAt', $shippedAt)
            ->setParameter('id', $order->getId())
            ->setParameter('states', GalleryPrintOrder::STATES_HELD_BY_LAB)
            ->getQuery()
            ->execute()
        ;
    }
}
