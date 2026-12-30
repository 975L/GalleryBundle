<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Model;

// Certificate data frozen onto the copy at sale, one object so the sql claim and orm paths cannot drift
final readonly class PrintCopySnapshot
{
    public function __construct(
        // The catalogue key, kept for the machines - the lab's sku is looked up from it, and it is what tells two sizes of one photograph apart
        public string $format,
        // The catalogue line as a human reads it ("30 x 40 cm, Hahnemühle Photo Rag"), which is what the certificate prints - the key above means nothing to a buyer
        public string $formatLabel,
        // Lab reference frozen at sale, so repointing a catalogue line never changes what is printed for a paid order
        public ?string $sku,
        public int $price,
        public string $workTitle,
        public ?string $credits,
        // Who issued the certificate, as the site was called that day. Frozen for the same reason as the rest: a site that is renamed has not reissued the certificates it already signed
        public string $issuer,
    ) {
    }
}
