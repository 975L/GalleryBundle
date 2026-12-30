<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service\Fulfilment;

use c975L\GalleryBundle\Contract\PrintFulfilmentInterface;
use c975L\GalleryBundle\Entity\GalleryPrintOrder;
use c975L\GalleryBundle\Exception\PrintFulfilmentException;

// No-lab provider: createOrder() throws so the order stays pending for a human, never claiming it was sent
class ManualFulfilment implements PrintFulfilmentInterface
{
    public function getName(): string
    {
        return 'manual';
    }

    public function createOrder(GalleryPrintOrder $order): string
    {
        throw new PrintFulfilmentException('Orders are placed by hand with this provider.');
    }

    // Nobody is asked, so nothing has changed: the admin moves the order along in the back-office as the printer reports
    public function getState(string $reference): string
    {
        return GalleryPrintOrder::STATE_PENDING;
    }

    // A printer with no api posts no callbacks
    public function readCallback(array $payload): ?array
    {
        return null;
    }
}
