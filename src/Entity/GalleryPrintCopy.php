<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Entity;

use c975L\GalleryBundle\Model\PrintCopySnapshot;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

// Edition register: limited editions have rows written upfront and claimed atomically, so two baskets cannot both get the last copy
#[ORM\Entity(repositoryClass: \c975L\GalleryBundle\Repository\GalleryPrintCopyRepository::class)]
#[ORM\Table(name: 'gallery_print_copy')]
#[ORM\UniqueConstraint(name: 'gallery_print_copy_number', columns: ['media_id', 'number'])]
class GalleryPrintCopy implements \Stringable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Detached rather than kept on permanent photo deletion, the row already holding the whole sale, so trash emptying hits no foreign key
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?GalleryMedia $media = null;

    // Rank in the edition, null for an open one. Unique per media and never reused: a cancelled order releases the row back to the edition, it does not renumber what has already been sold
    #[ORM\Column(nullable: true)]
    private ?int $number = null;

    // Null while the copy is still to be sold - which is the whole point for a limited edition, where the rows exist before any customer
    #[ORM\ManyToOne(inversedBy: 'copies')]
    private ?GalleryPrintOrder $order = null;

    // Format key and price frozen at sale, since the catalogue gets repriced but the certificate must say what was bought
    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $format = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $price = null;

    // Certificate data frozen at sale so later renames change nothing; columns as wide as their sources, since they are written after payment
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $formatLabel = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $sku = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $workTitle = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $credits = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $issuer = null;

    // Public certificate key and QR content, set at sale so an unsold copy's certificate cannot be reached by guessing
    #[ORM\Column(length: 36, unique: true, nullable: true)]
    #[Assert\Length(max: 36)]
    private ?string $certificate = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $soldAt = null;

    // Title and rank naming the copy, the frozen title once sold and the live one while still unsold
    public function __toString(): string
    {
        $title = $this->workTitle ?? $this->media?->getTitle() ?? '';

        if (null === $this->number) {
            return $title;
        }

        return sprintf('%s %d/%d', $title, $this->number, (int) $this->media?->getEditionSize());
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMedia(): ?GalleryMedia
    {
        return $this->media;
    }

    public function setMedia(?GalleryMedia $media): self
    {
        $this->media = $media;

        return $this;
    }

    public function getNumber(): ?int
    {
        return $this->number;
    }

    public function setNumber(?int $number): self
    {
        $this->number = $number;

        return $this;
    }

    public function getOrder(): ?GalleryPrintOrder
    {
        return $this->order;
    }

    public function setOrder(?GalleryPrintOrder $order): self
    {
        $this->order = $order;

        return $this;
    }

    // Still available to a buyer - the question the sale page asks of every row of an edition to say how many are left
    public function isAvailable(): bool
    {
        return null === $this->order;
    }

    public function getFormat(): ?string
    {
        return $this->format;
    }

    public function setFormat(?string $format): self
    {
        $this->format = $format;

        return $this;
    }

    public function getPrice(): ?int
    {
        return $this->price;
    }

    public function setPrice(?int $price): self
    {
        $this->price = $price;

        return $this;
    }

    public function getCertificate(): ?string
    {
        return $this->certificate;
    }

    public function setCertificate(?string $certificate): self
    {
        $this->certificate = $certificate;

        return $this;
    }

    public function getSoldAt(): ?\DateTimeImmutable
    {
        return $this->soldAt;
    }

    public function setSoldAt(?\DateTimeImmutable $soldAt): self
    {
        $this->soldAt = $soldAt;

        return $this;
    }

    // Freezes what the certificate will state. Called on the open-edition path, the numbered one writing the very same columns inside its claiming update (see GalleryPrintCopyRepository::claimNumber)
    public function applySnapshot(PrintCopySnapshot $snapshot): self
    {
        $this->format = $snapshot->format;
        $this->formatLabel = $snapshot->formatLabel;
        $this->sku = $snapshot->sku;
        $this->price = $snapshot->price;
        $this->workTitle = $snapshot->workTitle;
        $this->credits = $snapshot->credits;
        $this->issuer = $snapshot->issuer;

        return $this;
    }

    public function getFormatLabel(): ?string
    {
        return $this->formatLabel;
    }

    // What the lab is asked to print, and never the catalogue key next to it - the two are different strings and only this one means anything to a printer (see ProdigiFulfilment)
    public function getSku(): ?string
    {
        return $this->sku;
    }

    public function getWorkTitle(): ?string
    {
        return $this->workTitle;
    }

    public function getCredits(): ?string
    {
        return $this->credits;
    }

    public function getIssuer(): ?string
    {
        return $this->issuer;
    }
}
