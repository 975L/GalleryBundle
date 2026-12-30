<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Exception;

// Lab refusal or unreachable never fails the paid customer: the order shows pending for a human to retry or send by hand
class PrintFulfilmentException extends \RuntimeException
{
}
