<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use c975L\GalleryBundle\Entity\GalleryPrintOrder;

// Print letters PaymentBundle cannot send: edition numbers, certificate verification, signing, and the lab-triggered shipping notice
interface GalleryPrintEmailInterface
{
    // Tells the buyer of a limited edition their numbers and where to verify certificates, only for numbered copies
    public function editionSold(GalleryPrintOrder $order): void;

    // Tells the shop an art edition is waiting: a certificate to sign, a copy to number, and the order to release to the lab once it is done
    public function editionAwaitingSignature(GalleryPrintOrder $order): void;

    // Tells the buyer their prints have left the lab, whether the lab said so through a callback or when the nightly command asked (see GalleryPrintOrderTracker)
    public function shipped(GalleryPrintOrder $order): void;

    // Tells the shop a lab cancelled an accepted order, the customer having paid and the next step being a human decision
    public function cancelled(GalleryPrintOrder $order): void;
}
