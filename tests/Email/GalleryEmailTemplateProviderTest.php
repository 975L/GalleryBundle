<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Tests\Email;

use c975L\ConfigBundle\Service\CatalogueLocales;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\GalleryBundle\Email\GalleryEmailTemplateProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\XliffFileLoader;
use Symfony\Component\Translation\Translator;

// Checks seeded emails against real catalogues, since a mistyped key would be seeded and mailed as is
class GalleryEmailTemplateProviderTest extends TestCase
{
    // German is shipped and gets its rows, Japanese is not and gets none holding French sentences
    public function testEveryEmailIsDeclaredInTheLanguagesTheBundleShips(): void
    {
        $templates = $this->provider()->getEmailTemplates();

        $this->assertEqualsCanonicalizing([
            GalleryEmailTemplateProvider::TEMPLATE_EDITION_SOLD,
            GalleryEmailTemplateProvider::TEMPLATE_EDITION_SIGNATURE,
            GalleryEmailTemplateProvider::TEMPLATE_PRINT_SHIPPED,
            GalleryEmailTemplateProvider::TEMPLATE_PRINT_CANCELLED,
        ], array_keys($templates));
        foreach ($templates as $name => $blocksByLocale) {
            $this->assertSame(['fr', 'en', 'es', 'de'], array_keys($blocksByLocale), $name);
        }
    }

    public function testNoSentenceIsAnUntranslatedKey(): void
    {
        foreach ($this->provider()->getEmailTemplates() as $name => $blocksByLocale) {
            foreach ($blocksByLocale as $locale => $blocks) {
                foreach ($blocks as [, , , $content, $label]) {
                    $this->assertDoesNotMatchRegularExpression('/^email\./', $content . $label, sprintf('%s (%s)', $name, $locale));
                }
            }
        }
    }

    // Read from translations/, so a catalogue and a declaration cannot drift
    private function provider(): GalleryEmailTemplateProvider
    {
        $translator = new Translator('fr');
        $translator->setFallbackLocales(['fr']);
        $translator->addLoader('xlf', new XliffFileLoader());
        foreach (['fr', 'en', 'es', 'it', 'no', 'pt', 'sv', 'nl', 'de', 'fi', 'da', 'pl', 'el', 'cs', 'hu', 'ro', 'sk', 'bg', 'hr', 'sl', 'et', 'lv', 'lt', 'is'] as $locale) {
            $translator->addResource('xlf', __DIR__ . '/../../translations/gallery.' . $locale . '.xlf', $locale, 'gallery');
        }

        return new GalleryEmailTemplateProvider($translator, new CatalogueLocales($translator, new SiteLocales(['fr', 'en', 'es', 'de', 'ja'], 'fr')));
    }
}
