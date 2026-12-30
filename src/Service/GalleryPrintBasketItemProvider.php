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
use c975L\GalleryBundle\Entity\GalleryPrintCopy;
use c975L\GalleryBundle\Entity\GalleryPrintOrder;
use c975L\GalleryBundle\Model\PrintCopySnapshot;
use c975L\GalleryBundle\Model\PrintOffer;
use c975L\GalleryBundle\Repository\GalleryPrintCopyRepository;
use c975L\GalleryBundle\Repository\GalleryPrintFormatRepository;
use c975L\GalleryBundle\Repository\GalleryPrintOrderRepository;
use c975L\PaymentBundle\Contract\BasketItemProviderInterface;
use c975L\PaymentBundle\Contract\CatalogueBasketItemProviderInterface;
use c975L\PaymentBundle\Contract\RefundableBasketItemProviderInterface;
use c975L\PaymentBundle\Contract\ShippingBasketItemProviderInterface;
use c975L\PaymentBundle\Contract\WeighableBasketItemProviderInterface;
use c975L\PaymentBundle\Entity\Basket;
use c975L\PaymentBundle\Service\VatCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Plugs prints into PaymentBundle's basket and checkout (see BasketItemProviderInterface). What is sold is a photograph at one size, which is why every id here names both
class GalleryPrintBasketItemProvider implements BasketItemProviderInterface, CatalogueBasketItemProviderInterface, RefundableBasketItemProviderInterface, ShippingBasketItemProviderInterface, WeighableBasketItemProviderInterface
{
    public function __construct(
        private readonly GalleryPrintService $printService,
        private readonly GalleryPrintCopyRepository $copyRepository,
        private readonly GalleryPrintFormatRepository $formatRepository,
        private readonly GalleryPrintOrderRepository $orderRepository,
        private readonly PrintFulfilmentRegistry $fulfilmentRegistry,
        private readonly GalleryPrintOrderSender $orderSender,
        private readonly ConfigServiceInterface $configService,
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function getKind(): string
    {
        return 'gallery_print';
    }

    // Basket return url for a shopless gallery, the prefix being filled by GalleryRoutePrefixListener
    public function getCatalogueUrl(): ?string
    {
        return $this->urlGenerator->generate('gallery_index');
    }

    public function findItem(int | string $id): ?object
    {
        return $this->printService->findOffer($id);
    }

    public function validateAddition(object $item, int $quantity): ?string
    {
        // A removal never needs stock, so it must not be blocked by a sold-out edition
        if ($quantity <= 0) {
            return null;
        }

        if (!$item instanceof PrintOffer) {
            return $this->translator->trans('label.print_unavailable', [], 'gallery');
        }

        // Everything the sale page checked before showing a button, asked again: the page may have been open since the photograph was withdrawn, the shop closed or the original replaced by a smaller one
        if (!$this->printService->isPrintable($item->media) || !$item->format->isPublished()) {
            return $this->translator->trans('label.print_unavailable', [], 'gallery');
        }

        // The catalogue offers this size, but this photograph may not have the pixels for it - which is a question about the file and not about the format (see GalleryPrintService::getOffers)
        $offered = array_any(
            $this->printService->getOffers($item->media),
            static fn (PrintOffer $offer): bool => $offer->format->getSlug() === $item->format->getSlug(),
        );

        if (!$offered) {
            return $this->translator->trans('label.print_format_unavailable', [], 'gallery');
        }

        // Asked one click at a time, so it can only say the edition is out - not whether this basket already holds the last copies. validateCheckout() below is where the whole quantity is weighed
        $remaining = $this->printService->getRemaining($item->media);
        if (null !== $remaining && $remaining < 1) {
            return $this->translator->trans('label.print_edition_sold_out', [], 'gallery');
        }

        return null;
    }

    // The only check between a basket and a payment, and the one that matters for an edition: baskets sit for days, and thirty prints can sell in between
    public function validateCheckout(Basket $basket, array $itemsOfThisKind): ?string
    {
        // Several sizes of the same photograph draw from one edition - "thirty, all sizes and mountings combined" - so what is weighed is the total per photograph and not per line
        $wanted = [];

        foreach ($itemsOfThisKind as $id => $itemContent) {
            $offer = $this->printService->findOffer($id);

            if (null === $offer) {
                return $this->translator->trans('label.print_unavailable', [], 'gallery');
            }

            $error = $this->validateAddition($offer, (int) $itemContent['quantity']);
            if (null !== $error) {
                return $error;
            }

            $mediaId = (int) $offer->media->getId();
            $wanted[$mediaId] = ($wanted[$mediaId] ?? 0) + (int) $itemContent['quantity'];
        }

        foreach ($itemsOfThisKind as $id => $itemContent) {
            $offer = $this->printService->findOffer($id);
            $remaining = null === $offer ? null : $this->printService->getRemaining($offer->media);

            if (null !== $offer && null !== $remaining && $wanted[(int) $offer->media->getId()] > $remaining) {
                return $this->translator->trans('label.print_edition_not_enough', ['%count%' => $remaining], 'gallery');
            }
        }

        return null;
    }

    public function toBasketData(object $item, int $quantity): array
    {
        /** @var PrintOffer $item */
        $media = $item->media;
        $format = $item->format;
        $total = $quantity * (int) $format->getPrice();
        // Remaining edition as offered and sold counts for the basket buttons, 0 meaning open edition
        $remaining = $this->printService->getRemaining($media);
        $editionSize = (int) $media->getEditionSize();

        return [
            'item' => [
                // What every line of a basket is keyed and drawn by (see PaymentBundle's Basket:Item): the pair's own id, since neither the photograph nor the format is what was bought
                'id' => $item->getId(),
                'mediaId' => $media->getId(),
                'title' => $media->getTitle(),
                'slug' => $media->getSlug(),
                // Basket row picture and label with size and paper, to tell two sizes apart, frozen into the order
                'media' => $media->getThumbnailFilename(),
                'description' => $format->getLabel(),
                // Frozen here rather than read back from the catalogue: what an order says it sold has to keep saying it after a price rise or a change of paper
                'format' => $format->getSlug(),
                'formatLabel' => $format->getLabel(),
                'sku' => $format->getSku(),
                'weight' => $format->getWeight(),
                'price' => $format->getPrice(),
                // The shop's own currency, read here as the other providers do: a row prints its price with it, and an order keeps saying what it was charged in
                'currency' => (string) $this->configService->get('shop-currency'),
                'vat' => $format->getVat(),
                // What tells the two checkout paths apart once the basket is paid - one is printed straight away, the other waits for a signature
                'editionSize' => $media->getEditionSize(),
                // Read per line, where an edition is counted per photograph, all sizes together: the buttons stop a visitor short of what is left, and validateCheckout() is what actually holds the edition
                'limitedQuantity' => null === $remaining ? 0 : $editionSize,
                'orderedQuantity' => null === $remaining ? 0 : $editionSize - $remaining,
            ],
            'parent' => [
                'title' => $media->getCategory()?->getTitle(),
                'slug' => $media->getCategory()?->getSlug(),
                'image' => $media->getThumbnailFilename(),
                // Product page url given explicitly, as no single slug names a photograph, and absolute since order emails use it
                'url' => null === $media->getCategory() ? null : $this->urlGenerator->generate('gallery_media', [
                    'category' => $media->getCategory()->getSlug(),
                    'slug' => $media->getSlug(),
                ], UrlGeneratorInterface::ABSOLUTE_URL),
            ],
            'type' => 'gallery_print',
            'quantity' => $quantity,
            'totalVat' => VatCalculator::included($total, $format->getVat()),
            'total' => $total,
        ];
    }

    // Prints are posted only while the print service is switched on and its catalogue holds a format - see ShippingBasketItemProviderInterface
    public function shipsParcels(): bool
    {
        return $this->printService->isEnabled() && $this->formatRepository->count([]) > 0;
    }

    // What the line weighs, the format's packed weight frozen into the basket taken as many times as it was ordered - see WeighableBasketItemProviderInterface
    public function getWeight(array $itemData): ?int
    {
        // Read with defaults: a line snapshotted before formats were weighed carries no such key, and an unweighed format is counted as nothing rather than as zero
        $weight = $itemData['item']['weight'] ?? null;

        return null === $weight ? null : (int) $weight * max(1, (int) ($itemData['quantity'] ?? 1));
    }

    // A print is a sheet of paper in a tube - nothing here is ever delivered by e-mail
    public function getContentFlags(array $itemData): int
    {
        return Basket::CONTENT_FLAG_PHYSICAL;
    }

    // Nothing to carry across the payment: what was ordered is on the basket, and the lab is only told about it once the money is in
    public function onBasketValidated(Basket $basket, array $itemsOfThisKind, array $requestData): array
    {
        return [];
    }

    // Writes and numbers every print, returning the blocking error and whether a number was claimed, without reading the order back
    /**
     * @return array{0: ?string, 1: bool}
     */
    private function addCopies(array $itemsOfThisKind, GalleryPrintOrder $order): array
    {
        $error = null;
        $hasLimitedEdition = false;

        foreach ($itemsOfThisKind as $id => $itemContent) {
            // A photograph trashed or a format withdrawn between the checkout and the payment: the customer has paid, so the order is kept and flagged for a human
            $offer = $this->printService->findOffer($id);
            if (null === $offer) {
                $error = 'label.print_unavailable_after_payment';

                continue;
            }

            $snapshot = $this->snapshot($offer, $itemContent['item'] ?? []);

            for ($unit = 0; $unit < (int) $itemContent['quantity']; ++$unit) {
                $claimed = $this->addCopy($offer, $order, $snapshot);
                $error = false === $claimed ? 'label.print_edition_sold_out_after_payment' : $error;
                $hasLimitedEdition = $hasLimitedEdition || true === $claimed;
            }
        }

        return [$error, $hasLimitedEdition];
    }

    // Adds one print: true if a number was claimed, false if the edition ran out after checkout (order flagged), null for open
    private function addCopy(PrintOffer $offer, GalleryPrintOrder $order, PrintCopySnapshot $snapshot): ?bool
    {
        if ($offer->media->isLimitedEdition()) {
            return null !== $this->copyRepository->claimNumber($offer->media, $order, $snapshot);
        }

        $this->entityManager->persist(
            new GalleryPrintCopy()
                ->setMedia($offer->media)
                ->setOrder($order)
                ->setSoldAt(new \DateTimeImmutable())
                ->applySnapshot($snapshot)
        );

        return null;
    }

    // Writes and numbers the sale, then queues the lab order after commit, run once only so numbers are claimed once
    public function onBasketPaid(Basket $basket, array $itemsOfThisKind, array $checkoutData): void
    {
        if ([] === $itemsOfThisKind) {
            return;
        }

        $order = new GalleryPrintOrder()
            ->setBasket($basket)
            ->setProvider($this->fulfilmentRegistry->get()?->getName() ?? 'manual')
        ;

        // A rehearsal produces nothing real: no number burnt, no letter, no print ordered and billed by the lab - the order stays as the trace of the checkout tried
        if ($basket->isTestMode()) {
            $order
                ->setState(GalleryPrintOrder::STATE_CANCELLED)
                ->setLastError($this->translator->trans('label.print_order_test_mode', [], 'gallery'))
            ;
            $this->entityManager->persist($order);
            $this->entityManager->flush();

            return;
        }

        // Flushed before any copy is claimed, the claim being an UPDATE that needs the order's id - and needing it is what keeps the claim a single statement
        $this->entityManager->persist($order);
        $this->entityManager->flush();

        [$error, $hasLimitedEdition] = $this->addCopies($itemsOfThisKind, $order);

        if (null !== $error) {
            $order->setLastError($this->translator->trans($error, [], 'gallery'));
        }

        $this->entityManager->flush();

        if (null === $error) {
            $this->orderSender->defer((int) $order->getId(), $hasLimitedEdition);
        }
    }

    // Full refund cancels waiting orders and releases numbers; lab-held ones are flagged for manual cancellation
    public function onBasketRefunded(Basket $basket, array $itemsOfThisKind): void
    {
        if ($basket->isTestMode()) {
            return;
        }

        foreach ($this->orderRepository->findBy(['basket' => $basket]) as $order) {
            $this->takeBack($order);
        }

        $this->entityManager->flush();
    }

    // One order of a refunded basket, cancelled when it never reached the lab and flagged otherwise
    private function takeBack(GalleryPrintOrder $order): void
    {
        if (GalleryPrintOrder::STATE_CANCELLED === $order->getState()) {
            return;
        }

        if (\in_array($order->getState(), [...GalleryPrintOrder::STATES_HELD_BY_LAB, GalleryPrintOrder::STATE_SHIPPED], true)) {
            $order->setLastError($this->translator->trans('label.print_order_refunded_at_lab', [], 'gallery'));
            $this->logger->warning('Print order {id} refunded after it reached the lab {provider}: to cancel by hand', ['id' => $order->getId(), 'provider' => $order->getProvider(), 'reference' => $order->getReference()]);

            return;
        }

        $this->copyRepository->releaseNumbers($order);
        $order
            ->setState(GalleryPrintOrder::STATE_CANCELLED)
            ->setLastError($this->translator->trans('label.print_order_refunded', [], 'gallery'))
        ;
    }

    // Certificate values come from the basket line the visitor agreed to, catalogue only as fallback; credits and issuer read at sale
    /** @param array<string, mixed> $itemData */
    private function snapshot(PrintOffer $offer, array $itemData): PrintCopySnapshot
    {
        return new PrintCopySnapshot(
            format: (string) ($itemData['format'] ?? $offer->format->getSlug()),
            formatLabel: (string) ($itemData['formatLabel'] ?? $offer->format->getLabel()),
            sku: $itemData['sku'] ?? $offer->format->getSku(),
            price: (int) ($itemData['price'] ?? $offer->format->getPrice()),
            workTitle: (string) ($itemData['title'] ?? $offer->media->getTitle()),
            credits: $offer->media->getCredits(),
            issuer: (string) $this->configService->get('site-name'),
        );
    }
}
