<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Twig\Extension;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Twig\Attribute\AsTwigFunction;

// Body classes for viewer pages from "gallery-style" and "gallery-frame", allowlisted here against stale or imported values
class GalleryStyleExtension
{
    // Each value has its own block in sass/_gallery.scss, which GalleryStyleTest keeps in step with these two lists
    public const STYLES = ['light', 'dark'];
    public const FRAMES = ['none', 'thin', 'wide'];

    private const string PAGE_CLASS = 'gallery-page';
    private const string STYLE_SLUG = 'gallery-style';
    private const string FRAME_SLUG = 'gallery-frame';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // No or unknown style or config leaves only the gallery class, in site colors and the default frame
    #[AsTwigFunction('gallery_body_class')]
    public function getBodyClass(): string
    {
        $classes = [self::PAGE_CLASS];

        // The frame's own values ("none", "thin", "wide") are named after what they are and not after the gallery, hence the prefix - a class reading "gallery-page--none" would say nothing about what is none
        foreach ([self::STYLE_SLUG => ['', self::STYLES], self::FRAME_SLUG => ['frame-', self::FRAMES]] as $slug => [$prefix, $allowed]) {
            $value = trim((string) $this->configService->get($slug));

            if (\in_array($value, $allowed, true)) {
                $classes[] = self::PAGE_CLASS . '--' . $prefix . $value;
            }
        }

        return implode(' ', $classes);
    }
}
