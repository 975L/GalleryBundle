<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Entity;

use c975L\GalleryBundle\Model\GalleryLicense;
use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Contract\TrashableInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Trait\HasBlocksTrait;
use c975L\UiBundle\Entity\Trait\TrashableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

// Top-level gallery unit whose slug is the natural key for urls and import, so a collision is reported on the form, never suffixed
#[ORM\Entity(repositoryClass: \c975L\GalleryBundle\Repository\GalleryCategoryRepository::class)]
#[ORM\Table(name: 'gallery_category')]
#[UniqueEntity('slug')]
class GalleryCategory implements HasBlocksInterface, TrashableInterface, \Stringable, TranslatedRowInterface
{
    use HasBlocksTrait;
    // A back-office deletion only trashes; only the trash's permanent deletion (GalleryTrash::purgeCategory) reaches the cascade below
    use TrashableTrait;

    // Automatic gallery kinds, each with a provider of the same name, stored as strings not an enum so sites can add their own
    public const string AUTOMATIC_LATEST = 'latest';
    public const string AUTOMATIC_PRINTABLE = 'printable';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\Length(max: 100)]
    private ?string $slug = null;

    #[ORM\Column(length: 255)]
    #[Assert\Length(max: 255)]
    private ?string $title = null;

    // Rich text lead-in printed above the grid and, stripped, used as meta description; named like Page::$summarySocialNetwork for one name across bundles
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $summarySocialNetwork = null;

    // Hidden from all public pages (index, blocks, sitemap, menus, automatic galleries) while fully available in the back-office
    #[ORM\Column(options: ['default' => false])]
    private bool $hidden = false;

    // Usage rights of the gallery's photographs, which follow the gallery they are filed in (see GalleryLicense); a real column as the bundle reads it
    #[ORM\Column(length: 20, options: ['default' => GalleryLicense::RESERVED])]
    #[Assert\Length(max: 20)]
    private string $license = GalleryLicense::RESERVED;

    // Site-specific category fields in one JSON payload, so no migration per app; anything filtered, sorted or joined on stays a real column
    /** @var array<string, mixed>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $data = null;

    #[ORM\ManyToOne(targetEntity: GalleryMedia::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?GalleryMedia $coverMedia = null;

    // Catch-all category for uploads without one, flagged rather than matched by slug so it survives renames and translation
    #[ORM\Column(options: ['default' => false])]
    private bool $uncategorized = false;

    // Automatic gallery kind, null for ordinary ones, flagged to survive renames, a real row written by findOrCreateAutomatic(), one per kind by code and not by the schema
    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $automaticKind = null;

    // Not a column: an automatic gallery's medias belong to other categories, so they are handed over at read time
    /** @var list<GalleryMedia> */
    private array $automaticMedias = [];

    // Not columns: visible media count and a random one, computed in SQL per listing to avoid loading the relation; a null count means not provided
    private ?int $listingCount = null;
    private ?GalleryMedia $listingMedia = null;

    #[ORM\OneToMany(mappedBy: 'category', targetEntity: GalleryMedia::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $medias;

    // Editorial heading composed from UiBundle blocks, rendered above the grid
    #[ORM\ManyToMany(targetEntity: Block::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinTable(name: 'gallery_category_block')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $blocks;

    public function __construct()
    {
        $this->medias = new ArrayCollection();
        $this->blocks = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->title ?? '';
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

    public function getTitle(): ?string
    {
        return $this->translated['title'] ?? $this->title;
    }

    public function setTitle(?string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getSummarySocialNetwork(): ?string
    {
        return $this->translated['summarySocialNetwork'] ?? $this->summarySocialNetwork;
    }

    public function setSummarySocialNetwork(?string $summarySocialNetwork): self
    {
        $this->summarySocialNetwork = $summarySocialNetwork;

        return $this;
    }

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return $this->data ?? [];
    }

    /** @param array<string, mixed>|null $data */
    public function setData(?array $data): static
    {
        $this->data = $data;

        return $this;
    }

    // One field of what this site adds, read by name so a template never spells out the payload's shape
    public function getDataValue(string $key, mixed $default = null): mixed
    {
        return $this->getData()[$key] ?? $default;
    }

    public function getLicense(): string
    {
        return $this->license;
    }

    // Anything the bundle does not offer falls back on all rights reserved, the one licence that never gives away more than the author meant to
    public function setLicense(?string $license): self
    {
        $this->license = null !== $license && GalleryLicense::has($license) ? $license : GalleryLicense::RESERVED;

        return $this;
    }

    // The Creative Commons deed the photographs are published under, null when all rights are reserved
    public function getLicenseUrl(): ?string
    {
        return GalleryLicense::deedUrl($this->license);
    }

    // The licence's short name, null when all rights are reserved
    public function getLicenseName(): ?string
    {
        return GalleryLicense::name($this->license);
    }

    // The Creative Commons icons the licence is drawn with
    /** @return list<string> */
    public function getLicenseIcons(): array
    {
        return GalleryLicense::icons($this->license);
    }

    // The translation key naming the licence
    public function getLicenseLabel(): string
    {
        return GalleryLicense::label($this->license);
    }

    public function getCoverMedia(): ?GalleryMedia
    {
        return $this->coverMedia;
    }

    public function setCoverMedia(?GalleryMedia $coverMedia): self
    {
        $this->coverMedia = $coverMedia;

        return $this;
    }

    public function isHidden(): bool
    {
        return $this->hidden;
    }

    public function setHidden(?bool $hidden): self
    {
        $this->hidden = $hidden ?? false;

        return $this;
    }

    public function isUncategorized(): bool
    {
        return $this->uncategorized;
    }

    public function setUncategorized(?bool $uncategorized): self
    {
        $this->uncategorized = $uncategorized ?? false;

        return $this;
    }

    public function isAutomatic(): bool
    {
        return null !== $this->automaticKind;
    }

    public function getAutomaticKind(): ?string
    {
        return $this->automaticKind;
    }

    // Any non-empty kind is kept, as a dropped one would create a new category at every render; without a provider the gallery just shows empty
    public function setAutomaticKind(?string $automaticKind): self
    {
        $this->automaticKind = null !== $automaticKind && '' !== $automaticKind ? $automaticKind : null;

        return $this;
    }

    // The kinds the bundle ships, which is not the list of what is accepted - a site tagging a gallery of its own adds one nothing here knows about
    /** @return list<string> */
    public static function automaticKinds(): array
    {
        return [self::AUTOMATIC_LATEST, self::AUTOMATIC_PRINTABLE];
    }

    // Posed by the automatic providers alone, on the category of their own kind and on no other - a category given a list it isn't meant to show would report a media count it doesn't display
    /** @param list<GalleryMedia> $medias */
    public function setAutomaticMedias(array $medias): self
    {
        $this->automaticMedias = $medias;

        return $this;
    }

    // Posed by GalleryAutomaticProvider on the categories of a listing or a page: the count the grid shows and the media a tile without a cover is drawn from
    public function setListingSummary(int $count, ?GalleryMedia $media): self
    {
        $this->listingCount = $count;
        $this->listingMedia = $media;

        return $this;
    }

    /** @return Collection<int, GalleryMedia> */
    public function getMedias(): Collection
    {
        return $this->medias;
    }

    // Category's representative media, the chosen cover or a random one, never a trashed one
    public function getCoverOrRandomMedia(): ?GalleryMedia
    {
        // A masked cover is off the site as well, a 404 drawn as the tile and the og:image
        if (null !== $this->coverMedia && !$this->coverMedia->isDeleted() && !$this->coverMedia->isHidden()) {
            return $this->coverMedia;
        }

        // Drawn by the database for an ordinary gallery whose listing was summarized
        if (!$this->isAutomatic() && null !== $this->listingCount) {
            return $this->listingMedia;
        }

        $medias = $this->visibleMedias();
        if ([] === $medias) {
            return null;
        }

        // The automatic gallery shows its newest photo rather than one of them at random: its list is ordered by date of addition, and what it stands for is precisely what has just arrived
        return $this->isAutomatic() ? $medias[0] : $medias[array_rand($medias)];
    }

    // Back-office listing count of what the site shows, excluding the trash so it matches the grid
    public function getMediasCount(): int
    {
        return !$this->isAutomatic() && null !== $this->listingCount ? $this->listingCount : count($this->visibleMedias());
    }

    /** @return list<GalleryMedia> */
    private function visibleMedias(): array
    {
        // Handed over rather than held: the relation of an automatic gallery is empty by definition, and reading it would leave its tile blank and its count at zero
        if ($this->isAutomatic()) {
            return $this->automaticMedias;
        }

        // Hidden and trashed medias are excluded as in public reads, so cover and count match the public list
        return array_values(array_filter(
            $this->medias->toArray(),
            static fn (GalleryMedia $media): bool => !$media->isDeleted() && !$media->isHidden()
        ));
    }

    // Next media position, after all non-trashed medias, so uploads and moves never reorder existing ones nor start past an unused rank
    public function getNextMediaPosition(): int
    {
        $positions = $this->medias
            ->filter(static fn (GalleryMedia $media): bool => !$media->isDeleted())
            ->map(static fn (GalleryMedia $media): int => $media->getPosition())
            ->toArray()
        ;

        return [] === $positions ? 0 : max($positions) + 1;
    }

    public function addMedia(GalleryMedia $media): self
    {
        if (!$this->medias->contains($media)) {
            $this->medias->add($media);
            $media->setCategory($this);
        }

        return $this;
    }

    public function removeMedia(GalleryMedia $media): self
    {
        if ($this->medias->removeElement($media)) {
            if ($media->getCategory() === $this) {
                $media->setCategory(null);
            }
        }

        return $this;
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
            'title' => $this->title,
            'summarySocialNetwork' => $this->summarySocialNetwork,
            default => null,
        };
    }
}
