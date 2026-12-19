<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Entity\GalleryPrintFormat;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Service\AbstractRowTranslator;

// What this gallery says in another language - the words typed on a category, a photograph and a print format, stored beside the row as a page's are (see SiteBundle's PageTranslator), slugs, files, SKUs and credits left out, and nothing read at all on a single-language site
class GalleryTranslator extends AbstractRowTranslator
{
    // The vocabulary this bundle's rows are named with, the way Page and Product name theirs - a plain string, no foreign key ever pointing at it (see UiBundle's Translation)
    public const string OWNER_CATEGORY = 'gallery_category';

    public const string OWNER_MEDIA = 'gallery_media';

    public const string OWNER_PRINT_FORMAT = 'gallery_print_format';

    // The gallery's name, and the line a social network prints under its card
    public const array CATEGORY_FIELDS = ['title', 'summarySocialNetwork'];

    // What is read under a photograph. Its credits are left out: they name a person or an agency
    public const array MEDIA_FIELDS = ['title', 'description'];

    // What a buyer picks between: the format's own name, the paper it is drawn on and what that paper is
    public const array PRINT_FORMAT_FIELDS = ['label', 'paper', 'paperDescription'];

    // What this row's translations are filed under
    public function owner(TranslatedRowInterface $row): string
    {
        return match (true) {
            $row instanceof GalleryCategory => self::OWNER_CATEGORY,
            $row instanceof GalleryMedia => self::OWNER_MEDIA,
            $row instanceof GalleryPrintFormat => self::OWNER_PRINT_FORMAT,
            default => throw new \InvalidArgumentException(\sprintf('"%s" is not translated by this bundle.', $row::class)),
        };
    }

    // The texts of this row that are translated, its own name first
    /** @return list<string> */
    public function fields(TranslatedRowInterface $row): array
    {
        return match (true) {
            $row instanceof GalleryCategory => self::CATEGORY_FIELDS,
            $row instanceof GalleryMedia => self::MEDIA_FIELDS,
            $row instanceof GalleryPrintFormat => self::PRINT_FORMAT_FIELDS,
            default => throw new \InvalidArgumentException(\sprintf('"%s" is not translated by this bundle.', $row::class)),
        };
    }
}
