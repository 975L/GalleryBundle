<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Tests\Management;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\GalleryBundle\Management\GalleryGuidedProjectProvider;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use PHPUnit\Framework\TestCase;

class GalleryGuidedProjectProviderTest extends TestCase
{
    private const array LOCALES = ['en', 'fr', 'es', 'it', 'no', 'pt', 'sv', 'nl', 'de', 'fi', 'da', 'pl', 'el', 'cs', 'hu', 'ro', 'sk', 'bg', 'hr', 'sl', 'et', 'lv', 'lt', 'is'];

    private function createAdminUrlGenerator(array &$controllers = []): AdminUrlGeneratorInterface
    {
        $generator = $this->createStub(AdminUrlGeneratorInterface::class);
        $generator->method('unsetAll')->willReturnSelf();
        $generator->method('setController')->willReturnCallback(function (string $controller) use ($generator, &$controllers) {
            $controllers[] = $controller;

            return $generator;
        });
        $generator->method('setAction')->willReturnSelf();
        $generator->method('set')->willReturnSelf();
        $generator->method('generateUrl')->willReturn('/management/gallery');

        return $generator;
    }

    private function createProvider(array &$controllers = [], bool $printEnabled = true, bool $socialInstalled = true): GalleryGuidedProjectProvider
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(
            static fn (string $slug): mixed => match ($slug) {
                'gallery-print-enabled' => $printEnabled,
                'site-role-admin' => 'ROLE_ADMIN',
                default => 'ROLE_EDITOR',
            },
        );
        $bundles = $socialInstalled ? ['c975LSocialBundle' => 'c975L\\SocialBundle\\c975LSocialBundle'] : [];

        return new GalleryGuidedProjectProvider($this->createAdminUrlGenerator($controllers), $configService, $bundles);
    }

    // The 5000 block GuidedProjectProviderInterface reserves this bundle, at the step of 10 it states
    public function testGetGuidedProjectsContinuesTheOrderSequence(): void
    {
        $projects = $this->createProvider()->getGuidedProjects();

        $this->assertSame(
            ['gallery-creation', 'gallery-medias-arrangement', 'gallery-medias-move', 'gallery-media-detail', 'gallery-translation', 'gallery-trash', 'gallery-medias-recovery', 'gallery-latest', 'gallery-library-sorting', 'gallery-print-setup', 'gallery-print-order', 'gallery-social'],
            array_column($projects, 'slug')
        );
        $this->assertSame([5010, 5020, 5025, 5030, 5035, 5040, 5050, 5060, 5065, 5070, 5075, 5080], array_column($projects, 'order'));
    }

    // The print screens are listed whether or not the sale is open (see MenuProvider), so their parcours are too: the catalogue is written and an order rehearsed before the shop opens
    public function testThePrintProjectsAreOfferedWhetherOrNotTheShopIsOpen(): void
    {
        foreach ([false, true] as $printEnabled) {
            $controllers = [];
            $slugs = array_column($this->createProvider($controllers, $printEnabled)->getGuidedProjects(), 'slug');

            $this->assertContains('gallery-print-setup', $slugs);
            $this->assertContains('gallery-print-order', $slugs);
        }
    }

    // The publication order means nothing where SocialBundle is not there to publish
    public function testTheSocialProjectIsOnlyOfferedWhereSocialBundleIsInstalled(): void
    {
        $projects = $this->createProvider(socialInstalled: false)->getGuidedProjects();

        $this->assertNotContains('gallery-social', array_column($projects, 'slug'));
    }

    public function testEverySlugIsPrefixedWithTheBundleName(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            $this->assertStringStartsWith('gallery-', $project['slug'], 'A slug is unique across every bundle contributing projects');
        }
    }

    public function testEveryProjectCarriesTheGalleryTranslationDomainAndSteps(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            $this->assertSame('gallery', $project['translation_domain']);
            $this->assertNotEmpty($project['steps']);
        }
    }

    // Every gallery screen sits behind the site's editor role, so a parcours walking them is dropped for anybody else - the social one walking ConfigBundle's screen, held at the admin's
    public function testEveryProjectCarriesTheRoleOfTheScreenItWalks(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            $this->assertSame('gallery-social' === $project['slug'] ? 'ROLE_ADMIN' : 'ROLE_EDITOR', $project['role']);
        }
    }

    public function testNoStepSetsBothUrlAndHighlight(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            foreach ($project['steps'] as $index => $step) {
                $this->assertFalse(
                    isset($step['url']) && isset($step['highlight']),
                    sprintf('Step %d of "%s" sets both url and highlight', $index, $project['slug'])
                );
            }
        }
    }

    // Only the opening step leaves the screen, everything after it walking the one the user has been sent to
    public function testOnlyTheFirstStepOfEachProjectCarriesAnUrl(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            $steps = $project['steps'];

            $this->assertArrayHasKey('url', $steps[0], sprintf('Project "%s" does not open on a screen', $project['slug']));

            foreach (array_slice($steps, 1) as $index => $step) {
                $this->assertArrayNotHasKey('url', $step, sprintf('Step %d of "%s" leaves the screen again', $index + 1, $project['slug']));
            }
        }
    }

    // Each gallery parcours opens on the categories, the others on the library, print formats, orders or social settings
    public function testEveryProjectOpensOnTheScreenItWalks(): void
    {
        $controllers = [];
        $this->createProvider($controllers)->getGuidedProjects();

        $this->assertSame(
            [...array_fill(0, 8, 'GalleryCategoryCrudController'), 'GalleryMediaCrudController', 'GalleryPrintFormatCrudController', 'GalleryPrintOrderCrudController', 'ConfigCrudController'],
            array_map(static fn (string $fqcn): string => basename(str_replace('\\', '/', $fqcn)), $controllers)
        );
    }

    // EasyAdmin renders the form's save button as action-saveAndReturn, .action-save matching nothing and leaving the step highlighting an empty selection
    public function testEverySaveStepHighlightsTheEasyAdminSaveButton(): void
    {
        $saveSteps = [];

        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            foreach ($project['steps'] as $step) {
                if (str_ends_with($step['label'], '_save')) {
                    $saveSteps[] = $step;
                }
            }
        }

        $this->assertCount(4, $saveSteps, 'The creation, the media, the translation and the social parcours each walk the user to the save button once');

        foreach ($saveSteps as $step) {
            $this->assertSame('.action-saveAndReturn', $step['highlight']);
        }
    }

    // Steps only point at editor actions, permanent deletion being admin only and invisible to editors
    public function testNoStepHighlightsAnActionHeldAboveTheEditorRole(): void
    {
        $highlights = [];

        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            foreach ($project['steps'] as $step) {
                $highlights[] = $step['highlight'] ?? '';
            }
        }

        $this->assertNotContains('.action-deletePermanently', $highlights);
    }

    // A marker renamed in the template would leave its step highlighting nothing at all, the panel going on showing itself
    public function testEveryDataAttributeHighlightedExistsInTheTemplates(): void
    {
        $attributes = [];
        foreach ($this->highlights() as $highlight) {
            if (preg_match('/^\[(data-[a-z-]+)/', $highlight, $matches)) {
                $attributes[] = $matches[1];
            }
        }

        $this->assertNotEmpty($attributes);

        $templates = $this->templates(\dirname(__DIR__, 2) . '/templates/management/*.twig')
            // "data-content-locales" is the language tab strip ConfigBundle lays above every edit screen holding a language screen
            . $this->templates(\dirname(__DIR__, 2) . '/vendor/c975l/core-bundle/ConfigBundle/templates/management/_content_locale_tabs.html.twig');
        foreach ($attributes as $attribute) {
            $this->assertStringContainsString($attribute, $templates, sprintf('No management template carries "%s" anymore', $attribute));
        }
    }

    // Guards the two EasyAdmin chrome selectors, "action-<crudActionName>" ones being excluded as built from controller names
    public function testEveryClassHighlightedExistsInTheBundleOrEasyAdminTemplates(): void
    {
        $classes = [];
        foreach ($this->highlights() as $highlight) {
            foreach (['/^\.([a-z][a-z0-9_-]*)$/', '/\.([a-z][a-z0-9_-]*)$/'] as $pattern) {
                if (preg_match($pattern, $highlight, $matches) && !preg_match('/^action-[a-zA-Z]+$/', $matches[1])) {
                    $classes[] = $matches[1];
                    break;
                }
            }
        }

        $this->assertNotEmpty($classes);

        $templates = $this->templates(\dirname(__DIR__, 2) . '/templates/management/*.twig')
            . $this->templates(\dirname(__DIR__, 2) . '/vendor/easycorp/easyadmin-bundle/templates/*.twig')
            . $this->templates(\dirname(__DIR__, 2) . '/vendor/easycorp/easyadmin-bundle/templates/crud/*.twig');

        foreach ($classes as $class) {
            $this->assertStringContainsString($class, $templates, sprintf('Neither this bundle nor EasyAdmin carries "%s" anymore', $class));
        }
    }

    // Every "highlight" the parcours declare, whichever screen they walk
    private function highlights(): array
    {
        $highlights = [];
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            foreach ($project['steps'] as $step) {
                if (isset($step['highlight'])) {
                    $highlights[] = $step['highlight'];
                }
            }
        }

        return $highlights;
    }

    private function templates(string $pattern): string
    {
        $contents = '';
        foreach (glob($pattern) as $template) {
            $contents .= file_get_contents($template);
        }

        return $contents;
    }

    // A label or description with no translation reads as its own key in the panel, in whichever locale it is missing from
    public function testEveryLabelAndDescriptionIsTranslatedInEveryLocale(): void
    {
        foreach (self::LOCALES as $locale) {
            $translated = array_keys($this->translations($locale));

            foreach ($this->createProvider()->getGuidedProjects() as $project) {
                foreach ([$project, ...$project['steps']] as $item) {
                    $this->assertContains($item['label'], $translated, sprintf('"%s" is missing from the %s catalogue', $item['label'], $locale));
                    if (isset($item['description'])) {
                        $this->assertContains($item['description'], $translated, sprintf('"%s" is missing from the %s catalogue', $item['description'], $locale));
                    }
                }
            }
        }
    }

    // A step quoting a menu or a box under another name sends its reader looking for something the screen does not show
    public function testTheStepsQuoteTheLabelsShownOnScreen(): void
    {
        foreach (self::LOCALES as $locale) {
            $translations = $this->translations($locale);

            $this->assertStringContainsString($translations['label.gallery_medias'], $translations['label.guided_step_gallery_library_sorting_open'], $locale);
            $this->assertStringContainsString($translations['label.gallery_media_printable'], $translations['description.guided_step_gallery_print_setup_done'], $locale);
        }
    }

    /** @return array<string, string> */
    private function translations(string $locale): array
    {
        $xliff = new \DOMDocument();
        $xliff->load(\dirname(__DIR__, 2) . '/translations/gallery.' . $locale . '.xlf');

        $translations = [];
        foreach ($xliff->getElementsByTagName('trans-unit') as $unit) {
            $translations[$unit->getElementsByTagName('source')->item(0)->textContent] = $unit->getElementsByTagName('target')->item(0)->textContent;
        }

        return $translations;
    }
}
