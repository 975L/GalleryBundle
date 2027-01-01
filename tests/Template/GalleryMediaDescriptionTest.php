<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Tests\Template;

use PHPUnit\Framework\TestCase;

// The caption appears under the photo and in share metas, checked in the source since nothing renders the template
class GalleryMediaDescriptionTest extends TestCase
{
    private const string MEDIA_PAGE = 'templates/gallery/media.html.twig';

    // Most of a batch carries no caption, so the paragraph itself is conditional rather than rendered empty, and the line breaks typed in the textarea are kept
    public function testTheCaptionIsPrintedOnlyByAMediaCarryingOne(): void
    {
        $page = $this->read(self::MEDIA_PAGE);

        $this->assertStringContainsString('{% if media.description is not empty %}', $page);
        $this->assertStringContainsString('<p class="gallery-media-description">{{ media.description|nl2br }}</p>', $page);
    }

    // A legend is read before its credit: the caption sits under the media and above the credits line, as under a print
    public function testTheCaptionIsReadBeforeTheCredits(): void
    {
        $page = $this->read(self::MEDIA_PAGE);

        $caption = strpos($page, 'gallery-media-description');
        $credits = strpos($page, '<twig:c975LGallery:Gallery:Credits');

        $this->assertIsInt($caption);
        $this->assertIsInt($credits);
        $this->assertLessThan($credits, $caption);
    }

    // The page's own description metas, nobody summarising a photograph better than whoever filed it
    public function testTheCaptionIsWhatAShareOfThePageSays(): void
    {
        $this->assertStringContainsString(
            "{% set summarySocialNetwork = media.description is not empty\n    ? media.description",
            $this->read(self::MEDIA_PAGE)
        );
    }

    // Without a caption, the composed sentence stands, dropping a credit that names the site itself
    public function testAMediaWithoutACaptionFallsBackOnTheComposedSentence(): void
    {
        $this->assertStringContainsString(
            "{% set composedSummary = [siteName, category.title, media.title, media.credits == siteName ? null : media.credits]|filter(v => v is not empty)|join(' - ') %}",
            $this->read(self::MEDIA_PAGE)
        );
    }

    // A composed sentence shorter than a description is expected to be is said inside a translated one naming the media, its gallery and the site
    public function testAShortComposedSentenceFallsBackOnATranslatedOne(): void
    {
        $this->assertStringContainsString(
            ": (composedSummary|length >= 50 ? composedSummary : 'text.meta_media'|trans({'%media%': media.title is not empty ? media.title : category.title, '%category%': category.title, '%site%': siteName}, 'gallery')) %}",
            $this->read(self::MEDIA_PAGE)
        );

        foreach (['fr', 'en', 'es', 'it', 'no', 'pt', 'sv', 'nl', 'de', 'fi', 'da', 'pl', 'el', 'cs', 'hu', 'ro', 'sk', 'bg', 'hr', 'sl', 'et', 'lv', 'lt', 'is'] as $locale) {
            $this->assertStringContainsString('<source>text.meta_media</source>', $this->read('translations/gallery.' . $locale . '.xlf'), $locale);
        }
    }

    // The paragraph is styled by the bundle's own stylesheet rather than left to the site's paragraph rules
    public function testTheCaptionCarriesItsOwnRule(): void
    {
        $this->assertStringContainsString('.gallery-media-description {', $this->read('public/css/styles.css'));
    }

    private function read(string $relativePath): string
    {
        $path = \dirname(__DIR__, 2) . '/' . $relativePath;
        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }
}
