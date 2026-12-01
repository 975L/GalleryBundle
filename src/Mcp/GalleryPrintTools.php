<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Mcp;

use c975L\GalleryBundle\Entity\GalleryPrintCopy;
use c975L\GalleryBundle\Entity\GalleryPrintFormat;
use c975L\GalleryBundle\Entity\GalleryPrintOrder;
use c975L\GalleryBundle\Message\GalleryPrintOrderMessage;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Component\Messenger\MessageBusInterface;

// The print formats sold and the orders sent to the lab, as their screens show them: an editor reads and writes a format's description, an administrator its price, tax and whether it is offered, and sends an order again - one role above those screens, where an editor does it all
class GalleryPrintTools
{
    // Orders a list gives at most
    private const int LIMIT = 50;

    // The fields of a format an editor writes
    private const array FIELDS = ['slug', 'label', 'widthCm', 'heightCm', 'dpi', 'weight', 'sku', 'paper', 'paperDescription', 'position'];

    public function __construct(
        private readonly GalleryRows $rows,
        private readonly EntityManagerInterface $entityManager,
        private readonly MessageBusInterface $messageBus,
    ) {
    }

    // Every print format, in their order
    /** @return list<array<string, mixed>> */
    public function formats(): array
    {
        $this->rows->editor();

        return array_map(self::format(...), $this->entityManager->getRepository(GalleryPrintFormat::class)->findBy([], ['position' => 'ASC']));
    }

    // A print format added, unoffered until an administrator offers it, or the one named changed in the fields given only, an offered one by an administrator
    /**
     * @param ?int                 $format id of the format changed, none to add one
     * @param array<string, mixed> $fields among slug (its unique key), label (its name shown to buyers), widthCm, heightCm, dpi (the resolution a media needs), weight (grams, for the shipping), sku (the lab's reference), paper, paperDescription and position
     *
     * @return array<string, mixed>
     */
    public function saveFormat(?int $format = null, array $fields = []): array
    {
        $this->rows->editor();
        $unknown = array_diff(array_keys($fields), self::FIELDS);
        if ([] !== $unknown) {
            throw new ToolCallException(sprintf('The fields are among %s.', implode(', ', self::FIELDS)));
        }
        $row = null === $format ? $this->newFormat() : $this->found($format);

        // A format on offer is what buyers order and the lab ships: changing it is an administrator's
        if ($row->isPublished()) {
            $this->rows->admin();
        }
        self::fillText($row, $fields);
        self::fillNumbers($row, $fields);
        $this->rows->save($row);

        return self::format($row);
    }

    // A format's price, tax and offer, only those given
    /**
     * @param int    $format    id of the format
     * @param ?int   $price     its price in cents
     * @param ?float $vat       its tax rate in percent
     * @param ?bool  $published whether it is offered
     *
     * @return array<string, mixed>
     */
    public function sale(int $format, ?int $price = null, ?float $vat = null, ?bool $published = null): array
    {
        $this->rows->admin();
        $row = $this->found($format);
        $row->setPrice($price ?? $row->getPrice())
            ->setVat($vat ?? $row->getVat())
            ->setPublished($published ?? $row->isPublished());
        $this->rows->save($row);

        return self::format($row);
    }

    // The orders sent to the lab, of one state or of all, the latest first, the buyer named by the basket's number only
    /**
     * @param ?string $state pending, sent, producing, shipped, cancelled or failed
     *
     * @return list<array<string, mixed>>
     */
    public function orders(?string $state = null): array
    {
        $this->rows->editor();
        $criteria = null === $state ? [] : ['state' => $state];

        return array_map(self::order(...), $this->entityManager->getRepository(GalleryPrintOrder::class)->findBy($criteria, ['createdAt' => 'DESC'], self::LIMIT));
    }

    // An order sent to the lab again: one pending or failed goes back to pending and leaves, as the screen's button does
    /**
     * @param int $order id of the order
     *
     * @return array<string, mixed>
     */
    public function release(int $order): array
    {
        $this->rows->admin();
        $found = $this->entityManager->find(GalleryPrintOrder::class, $order);
        if (!$found instanceof GalleryPrintOrder) {
            throw new ToolCallException(sprintf('No order %d.', $order));
        }
        if (!$found->needsAttention()) {
            throw new ToolCallException('Only a pending or failed order is sent again.');
        }
        $found->setState(GalleryPrintOrder::STATE_PENDING);
        $this->entityManager->flush();
        $this->messageBus->dispatch(new GalleryPrintOrderMessage($order));

        return self::order($found);
    }

    // The texts of a format given, the rest left as it was
    /** @param array<string, mixed> $fields */
    private static function fillText(GalleryPrintFormat $row, array $fields): void
    {
        $row->setSlug(self::text($fields, 'slug') ?? $row->getSlug())
            ->setLabel(self::text($fields, 'label') ?? $row->getLabel())
            ->setSku(self::text($fields, 'sku') ?? $row->getSku())
            ->setPaper(self::text($fields, 'paper') ?? $row->getPaper())
            ->setPaperDescription(self::text($fields, 'paperDescription') ?? $row->getPaperDescription());
    }

    // The numbers of a format given, the rest left as it was
    /** @param array<string, mixed> $fields */
    private static function fillNumbers(GalleryPrintFormat $row, array $fields): void
    {
        $row->setWidthCm(self::number($fields, 'widthCm') ?? $row->getWidthCm())
            ->setHeightCm(self::number($fields, 'heightCm') ?? $row->getHeightCm())
            ->setDpi(self::number($fields, 'dpi') ?? $row->getDpi())
            ->setWeight(self::number($fields, 'weight') ?? $row->getWeight())
            ->setPosition(self::number($fields, 'position') ?? $row->getPosition());
    }

    // A text field given, trimmed, null when not given
    /** @param array<string, mixed> $fields */
    private static function text(array $fields, string $key): ?string
    {
        return \is_scalar($fields[$key] ?? null) ? trim((string) $fields[$key]) : null;
    }

    // A whole number given, null when not given
    /** @param array<string, mixed> $fields */
    private static function number(array $fields, string $key): ?int
    {
        return is_numeric($fields[$key] ?? null) ? (int) $fields[$key] : null;
    }

    // A new format, unoffered until an administrator offers it
    private function newFormat(): GalleryPrintFormat
    {
        $row = new GalleryPrintFormat()->setPublished(false);
        $this->entityManager->persist($row);

        return $row;
    }

    // A format by its id
    private function found(int $id): GalleryPrintFormat
    {
        return $this->entityManager->find(GalleryPrintFormat::class, $id) ?? throw new ToolCallException(sprintf('No print format %d.', $id));
    }

    // A format as the tools give it
    /** @return array<string, mixed> */
    private static function format(GalleryPrintFormat $format): array
    {
        return ['id' => $format->getId(), 'slug' => $format->getSlug(), 'label' => $format->getLabel(), 'widthCm' => $format->getWidthCm(), 'heightCm' => $format->getHeightCm(), 'dpi' => $format->getDpi(), 'weight' => $format->getWeight(), 'sku' => $format->getSku(), 'paper' => $format->getPaper(), 'paperDescription' => $format->getPaperDescription(), 'position' => $format->getPosition(), 'price' => $format->getPrice(), 'vat' => $format->getVat(), 'published' => $format->isPublished()];
    }

    // An order as the tools give it
    /** @return array<string, mixed> */
    private static function order(GalleryPrintOrder $order): array
    {
        return [
            'id' => $order->getId(),
            'basket' => $order->getBasket()?->getNumber(),
            'state' => $order->getState(),
            'provider' => $order->getProvider(),
            'reference' => $order->getReference(),
            'lastError' => $order->getLastError(),
            'created' => $order->getCreatedAt()?->format('Y-m-d H:i'),
            'sent' => $order->getSentAt()?->format('Y-m-d H:i'),
            'shipped' => $order->getShippedAt()?->format('Y-m-d H:i'),
            'copies' => array_values(array_map(static fn (GalleryPrintCopy $copy): array => ['media' => $copy->getMedia()?->getId(), 'number' => $copy->getNumber(), 'format' => $copy->getFormatLabel(), 'price' => $copy->getPrice()], $order->getCopies()->toArray())),
        ];
    }
}
