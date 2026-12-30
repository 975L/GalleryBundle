<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Entity;

use c975L\UiBundle\Contract\TranslatedRowInterface;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

// One print catalogue line (size, paper, price, lab sku), an entity rather than JSON config since admins change it often
#[ORM\Entity(repositoryClass: \c975L\GalleryBundle\Repository\GalleryPrintFormatRepository::class)]
#[ORM\Table(name: 'gallery_print_format')]
#[UniqueEntity('slug')]
class GalleryPrintFormat implements \Stringable, TranslatedRowInterface
{
    // Below this resolution a print shows pixels; overridable per format since viewing distances differ
    public const DEFAULT_DPI = 300;

    // Maximum aspect ratio difference between photo and format to still offer that size, tolerating rounding such as 24x30 vs 4:3
    public const RATIO_TOLERANCE = 0.03;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // What a basket line and an old order name this format by, so a renamed label never orphans what was already sold
    #[ORM\Column(length: 50, unique: true)]
    #[Assert\Length(max: 50)]
    private ?string $slug = null;

    // What the customer reads - "30 x 45 cm, Hahnemühle Photo Rag" - written by the admin rather than translated: a catalogue is a shop's own words, and a paper has one name
    #[ORM\Column(length: 255)]
    #[Assert\Length(max: 255)]
    private ?string $label = null;

    #[ORM\Column]
    #[Assert\Positive]
    private ?int $widthCm = null;

    #[ORM\Column]
    #[Assert\Positive]
    private ?int $heightCm = null;

    #[ORM\Column(options: ['default' => self::DEFAULT_DPI])]
    #[Assert\Positive]
    private int $dpi = self::DEFAULT_DPI;

    // VAT included, in cents, as everywhere in this ecosystem (see PaymentBundle's VatCalculator)
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private ?int $price = null;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 100)]
    private float $vat = 20.0;

    // Packed weight in grams, null if unweighed (counted as nothing), read by PaymentBundle's WeighableBasketItemProviderInterface
    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $weight = null;

    // What the lab calls this product. The only field here that belongs to the lab and not to the shop - changing lab rewrites this column and nothing else
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $sku = null;

    // Paper as its own field, so the visitor sees sizes grouped under paper headings instead of one flat list
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $paper = null;

    // Sentence under the paper heading saying what the paper is for, written by the import and editable by the shop
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $paperDescription = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $position = 0;

    #[ORM\Column(options: ['default' => true])]
    private bool $published = true;

    public function __toString(): string
    {
        return $this->label ?? (string) $this->slug;
    }

    // Unmapped translation overlay for the rendered language, so Doctrine never writes it over the original text; set only by GalleryTranslator
    /** @var array<string, string|null>|null */
    private ?array $translated = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): self
    {
        $this->slug = $slug;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->translated['label'] ?? $this->label;
    }

    public function setLabel(?string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function getWidthCm(): ?int
    {
        return $this->widthCm;
    }

    public function setWidthCm(?int $widthCm): self
    {
        $this->widthCm = $widthCm;

        return $this;
    }

    public function getHeightCm(): ?int
    {
        return $this->heightCm;
    }

    public function setHeightCm(?int $heightCm): self
    {
        $this->heightCm = $heightCm;

        return $this;
    }

    public function getDpi(): int
    {
        return $this->dpi;
    }

    public function setDpi(int $dpi): self
    {
        $this->dpi = $dpi;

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

    public function getVat(): float
    {
        return $this->vat;
    }

    public function setVat(float $vat): self
    {
        $this->vat = $vat;

        return $this;
    }

    public function getWeight(): ?int
    {
        return $this->weight;
    }

    public function setWeight(?int $weight): self
    {
        $this->weight = $weight;

        return $this;
    }

    public function getSku(): ?string
    {
        return $this->sku;
    }

    public function setSku(?string $sku): self
    {
        $this->sku = $sku;

        return $this;
    }

    public function getPaper(): ?string
    {
        return $this->translated['paper'] ?? $this->paper;
    }

    public function setPaper(?string $paper): self
    {
        $this->paper = $paper;

        return $this;
    }

    public function getPaperDescription(): ?string
    {
        return $this->translated['paperDescription'] ?? $this->paperDescription;
    }

    public function setPaperDescription(?string $paperDescription): self
    {
        $this->paperDescription = $paperDescription;

        return $this;
    }

    // What the size reads as on its own, the paper being written above it once - a heading and its lines, instead of the paper repeated on each
    public function getSizeLabel(): string
    {
        return sprintf('%d × %d cm', (int) $this->widthCm, (int) $this->heightCm);
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): self
    {
        $this->position = $position;

        return $this;
    }

    public function isPublished(): bool
    {
        return $this->published;
    }

    public function setPublished(?bool $published): self
    {
        $this->published = $published ?? true;

        return $this;
    }

    // Always at or above 1, so a portrait format and its landscape twin compare to a photograph the same way round - what is being matched is proportions, not orientation, and a lab prints either
    public function getRatio(): float
    {
        $long = max((int) $this->widthCm, (int) $this->heightCm);
        $short = min((int) $this->widthCm, (int) $this->heightCm);

        return $short > 0 ? $long / $short : 0.0;
    }

    // The long edge in pixels a file must have to be printed here without showing them
    public function getRequiredPixels(): int
    {
        return (int) ceil(max((int) $this->widthCm, (int) $this->heightCm) / 2.54 * $this->dpi);
    }

    // Whether a photograph of these proportions belongs at this size at all. Asked before anything is priced, so a 3:2 photograph is never offered a square print it would have to be cropped into
    public function acceptsRatio(float $ratio): bool
    {
        $own = $this->getRatio();

        return $own > 0.0 && abs($ratio - $own) / $own <= self::RATIO_TOLERANCE;
    }

    // Lays a language's texts over the row's for this render only; called by GalleryTranslator on the front, forms keep reading the row
    /** @param array<string, string|null> $values field => value */
    public function setTranslated(array $values): void
    {
        $this->translated = $values;
    }

    // The row's own text whatever the rendered language, offered as translation source and telling an untouched field from a written one
    public function getUntranslated(string $field): ?string
    {
        return match ($field) {
            'label' => $this->label,
            'paper' => $this->paper,
            'paperDescription' => $this->paperDescription,
            default => null,
        };
    }
}
