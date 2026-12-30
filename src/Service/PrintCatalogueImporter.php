<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\GalleryBundle\Contract\PrintCatalogueProviderInterface;
use c975L\GalleryBundle\Entity\GalleryPrintFormat;
use c975L\GalleryBundle\Model\PrintCatalogueEntry;
use c975L\GalleryBundle\Model\PrintCatalogueImportReport;
use c975L\GalleryBundle\Repository\GalleryPrintFormatRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;

// Fills an empty print catalogue from the lab without ever refilling, updating only rows still as shipped, admin edits kept
class PrintCatalogueImporter
{
    /** @param iterable<PrintCatalogueProviderInterface> $catalogues */
    public function __construct(
        private readonly iterable $catalogues,
        private readonly ConfigServiceInterface $configService,
        private readonly GalleryPrintFormatRepository $formatRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
        // The site's language and not the admin's: the sentence written here is read by the customer, whatever language the back-office was opened in
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $locale = 'en',
    ) {
    }

    // The catalogue of the lab the site prints at, or null when that lab proposes none - a site printing by hand has nothing to import
    public function getCatalogue(): ?PrintCatalogueProviderInterface
    {
        $name = $this->configService->get('gallery-print-provider');

        if (!\is_string($name) || '' === $name) {
            return null;
        }

        foreach ($this->catalogues as $catalogue) {
            if ($catalogue->getName() === $name) {
                return $catalogue;
            }
        }

        return null;
    }

    // Imports missing lines, refreshes untouched ones and reports, skipping by slug and sku to avoid duplicates
    public function import(): PrintCatalogueImportReport
    {
        $catalogue = $this->getCatalogue();

        // Nothing was imported, so there is nothing whose references went unchecked either
        if (null === $catalogue) {
            return new PrintCatalogueImportReport(0, 0, [], false);
        }

        [$missing, $refreshed] = $this->sortOut($catalogue);

        // Asked only about what is about to be written, so a catalogue already imported costs nothing to run again
        $unknown = [] === $missing ? [] : $catalogue->findUnknownSkus(array_map(static fn (PrintCatalogueEntry $entry): string => $entry->sku, $missing));
        $imported = $this->write($missing, $unknown);

        if ($imported > 0 || $refreshed > 0) {
            $this->entityManager->flush();
        }

        return new PrintCatalogueImportReport($imported, \count($catalogue->getEntries()) - \count($missing), $unknown ?? [], null === $unknown, $refreshed);
    }

    // Splits the catalogue in two against what the shop already has: the lines it has never seen, and the count of those it holds whose shipped sentence or resolution it just brought up to date
    /** @return array{0: list<PrintCatalogueEntry>, 1: int} */
    private function sortOut(PrintCatalogueProviderInterface $catalogue): array
    {
        $existing = $this->findExisting();
        $missing = [];
        $refreshed = 0;

        foreach ($catalogue->getEntries() as $entry) {
            $format = $existing[$entry->slug] ?? $existing[$entry->sku] ?? null;

            if (null === $format) {
                $missing[] = $entry;
            } elseif ($this->refresh($format, $entry)) {
                ++$refreshed;
            }
        }

        return [$missing, $refreshed];
    }

    // Writes only lines the lab knows, as an unknown reference would be sold then refused
    /**
     * @param list<PrintCatalogueEntry> $missing
     * @param list<string>|null         $unknown
     */
    private function write(array $missing, ?array $unknown): int
    {
        $imported = 0;

        foreach ($missing as $entry) {
            if (null !== $unknown && \in_array($entry->sku, $unknown, true)) {
                continue;
            }

            $this->entityManager->persist($entry->toFormat($this->describe($entry)));
            ++$imported;
        }

        return $imported;
    }

    // The rows already there, reachable by their slug and by their sku alike.
    /** @return array<string, GalleryPrintFormat> */
    private function findExisting(): array
    {
        $existing = [];

        foreach ($this->formatRepository->findAll() as $format) {
            $existing[(string) $format->getSlug()] = $format;
            $existing[(string) $format->getSku()] = $format;
        }

        return $existing;
    }

    // Updates a row still carrying the previously shipped text or resolution, and says whether anything changed
    private function refresh(GalleryPrintFormat $format, PrintCatalogueEntry $entry): bool
    {
        $changed = false;
        $description = $this->describe($entry);
        $current = (string) $format->getPaperDescription();

        // Only the sentence of an earlier release is rewritten - a row without one was built by hand, and its silence is the admin's
        if ($description !== $current && $this->describe($entry, 'en') === $current) {
            $format->setPaperDescription($description);
            $changed = true;
        }

        if (GalleryPrintFormat::DEFAULT_DPI === $format->getDpi() && $entry->dpi !== $format->getDpi()) {
            $format->setDpi($entry->dpi);
            $changed = true;
        }

        return $changed;
    }

    // The paper's sentence in the site's language - or as the catalogue wrote it, when it wrote a sentence rather than an id
    private function describe(PrintCatalogueEntry $entry, ?string $locale = null): string
    {
        return $this->translator->trans($entry->paperDescription, [], 'gallery', $locale ?? $this->locale);
    }
}
