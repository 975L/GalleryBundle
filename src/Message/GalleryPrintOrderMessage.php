<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Message;

// Carries an order id, asynchronously, so a slow third-party lab never delays the payment webhook, which retries on timeout
readonly class GalleryPrintOrderMessage
{
    public function __construct(public int $orderId)
    {
    }
}
