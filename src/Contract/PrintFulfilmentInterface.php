<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Contract;

use c975L\GalleryBundle\Entity\GalleryPrintOrder;
use c975L\GalleryBundle\Exception\PrintFulfilmentException;

// One lab, only what talking to it requires: a driver gets an already priced and numbered order; implement, tag and name it in "gallery-print-provider"
interface PrintFulfilmentInterface
{
    // The name this driver answers to in "gallery-print-provider", lowercase and stable - it is stored in configuration and in every order this driver sent
    public function getName(): string;

    // Sends the order to the lab and returns its reference; called from a message handler, so it may be slow and may throw, leaving the order to be retried
    /** @throws PrintFulfilmentException when the lab refused the order or could not be reached */
    public function createOrder(GalleryPrintOrder $order): string;

    // What the lab currently says about an order it accepted, as one of GalleryPrintOrder::STATE_*. Only ever asked for an order the lab acknowledged, so an unknown reference is an error and not a null.
    /** @throws PrintFulfilmentException when the lab could not be reached or does not know that reference */
    public function getState(string $reference): string;

    // Reads a lab callback into order and state, or null if ignored; the request is already authenticated, a signing lab's driver verifies it and throws on mismatch
    /**
     * @param array<string, mixed> $payload the decoded callback body
     *
     * @return array{reference: string, state: string}|null
     *
     * @throws PrintFulfilmentException when the payload claims to be signed and the signature does not hold
     */
    public function readCallback(array $payload): ?array;
}
