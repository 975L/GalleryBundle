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

// The category is the top-level unit of the gallery - a site's galleries are its categories, there is no container above them
// The slug is the category's natural key: the front-office url resolves on it (see GalleryController::resolveCategory) and the import matches on it (see GalleryImportProvider), so it can't be allowed to collide
// A collision is reported on the form and the category isn't saved, rather than being silently worked around with a numeric suffix that would leave the admin with two look-alike categories
#[ORM\Entity(repositoryClass: \c975L\GalleryBundle\Repository\GalleryCategoryRepository::class)]
#[ORM\Table(name: 'gallery_category')]
#[UniqueEntity('slug')]
class GalleryCategory implements HasBlocksInterface, TrashableInterface, \Stringable, TranslatedRowInterface
{
    use HasBlocksTrait;
    // A category deleted from the back-office only lands here, its medias and their files untouched - what actually removes them is the trash's own permanent deletion, row button or batch (see GalleryTrash::purgeCategory), the only path left that reaches the cascade below
    use TrashableTrait;

    // The kinds of automatic gallery, each answered by a provider of the same name (see GalleryAutomaticProvider). Stored strings and not an enum, so a site adding a kind of its own has nothing of this bundle's to extend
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

    // The category's own lead-in, rich text typed in the back-office (see GalleryCategoryCrudController) - printed above the grid and, stripped of its markup, used as the page's description/og:description meta. One field for both: what introduces a gallery to a reader is what introduces it to a search engine, and an admin having to type the same sentence twice would leave one of them stale
    // Named after SiteBundle's Page::$summarySocialNetwork, and ConfigBundle's UrlMetadata::$summarySocialNetwork, rather than after what it prints: it is the same text in the same role across the three, the one both layouts read through the Twig variable of that very name, and one name for it is what keeps a site from having to learn a second one per bundle
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $summarySocialNetwork = null;

    // Withheld from every public page while staying whole in the back-office, exactly as GalleryMedia::$hidden withholds one photograph - a gallery being prepared, or one an admin takes down for a season, without emptying it nor trashing it
    // What it drops out of is what findAllOrdered() answers (index, blocks, sitemap, menu links), plus the medias it holds, which leave the automatic galleries with it (see GalleryMediaRepository::latestMedias) - the back-office lists it like any other, its own edit screen being where it is filled and shown again
    #[ORM\Column(options: ['default' => false])]
    private bool $hidden = false;

    // What the gallery's photographs may be used for, each photograph following the gallery it is filed in - including where an automatic gallery shows it among others (see GalleryLicense). A real column rather than a key of $data below, which is what a site adds and the bundle never reads
    #[ORM\Column(length: 20, options: ['default' => GalleryLicense::RESERVED])]
    #[Assert\Length(max: 20)]
    private string $license = GalleryLicense::RESERVED;

    // The fields this site adds to a gallery and no other site has, held as one JSON payload rather than a column each - same reasoning as UiBundle's Block::$data: what a single site needs is then a form type it declares (see GalleryCustomizationProviderInterface::getCategoryDataFormType()), no schema migration for every app running this bundle. Anything the database itself has to filter, sort or join on stays a real column
    /** @var array<string, mixed>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $data = null;

    #[ORM\ManyToOne(targetEntity: GalleryMedia::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?GalleryMedia $coverMedia = null;

    // Auto-created catch-all category a Gallery's medias fall back to when no real category is picked at upload time (see GalleryCategoryRepository::findOrCreateUncategorized) - flagged rather than matched by slug so it survives a title/slug translation or edit
    #[ORM\Column(options: ['default' => false])]
    private bool $uncategorized = false;

    // Which gallery a category holds instead of medias of its own, null for an ordinary one: the last additions (see GalleryLatestProvider), or the photographs on sale as prints (see GalleryPrintableProvider). Flagged rather than matched by slug, exactly as the catch-all above, so it survives a rename - and written by GalleryCategoryRepository::findOrCreateAutomatic(), the import guarding against a second one of a kind (see GalleryImportProvider::import): the schema does not enforce it
    // A kind and not a flag because there is more than one of them, and because every screen still only ever asks whether the category is automatic - what it gathers is the provider's business
    // It is a real row rather than a category built on the fly, so it is arranged, described, given a heading, linked from a menu and declared in the sitemap like any other gallery, without a single screen having to learn a second kind of category
    // Wide enough for a kind a site names itself, the column being what the category is found back by: a value cut down on the way in would never match the lookup again, and a fresh category would be written at every render
    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $automaticKind = null;

    // Not a column: an automatic gallery's medias belong to other categories, so they are handed over at read time rather than held by the relation below - everything reading a category's medias (its index tile, its count, its og:image) then works on it without knowing which kind it has in hand
    /** @var list<GalleryMedia> */
    private array $automaticMedias = [];

    // Not columns either: how many medias the category shows and one of them drawn at random, counted in SQL for a whole listing (see GalleryMediaRepository::summarizeVisibleByCategories) so neither a tile nor a page ever loads the lazy relation below. A null count means nobody handed one over, which is not the same as zero
    private ?int $listingCount = null;
    private ?GalleryMedia $listingMedia = null;

    #[ORM\OneToMany(mappedBy: 'category', targetEntity: GalleryMedia::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $medias;

    // Editorial heading composed in the back-office and rendered above the grid (see gallery/category.html.twig), so a category can introduce its medias with any of UiBundle's block kinds instead of only ever being a wall of thumbnails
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

    // What this row says in the language being rendered, laid over the texts below and stored nowhere on the row: unmapped on purpose, Doctrine computing its changeset from the mapped properties and never from these getters, so a screen rendered in English cannot write English over the text the row was written in (see GalleryTranslator, the only thing that sets it)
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

    // Any non-empty kind is kept, the bundle's two and a site's own alike (see AutomaticGalleryInterface): the kind is what the category is found back by, and one silently dropped had a fresh category written at every render
    // A kind whose provider is gone stays stored and costs nothing - no provider answers it, so the gallery simply shows empty until an admin trashes it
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

    // The face the category shows wherever it stands for itself - its index tile, its back-office row, its page's og:image - being the cover an admin picked, or one of its medias at random until one is (see GalleryCategoryCrudController::saveMediasLayout())
    // A trashed media is never drawn, nor kept as a cover: it is a photo an admin took off the site, and having it stand for the whole category on the index would put it back on the very page it was removed from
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

    // What the back-office category listing shows instead of the medias themselves, the medias being managed from the category's own edit screen (see GalleryCategoryCrudController)
    // Counts what the site shows, not what the table holds: the number is read next to the category everywhere, and one that kept counting the trash would never match the grid it names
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

        // Hidden left out as well as the trash, exactly as the public reads leave it out (see GalleryMediaRepository::findVisibleByCategory) - the cover and the count this feeds are public, and the two paths have to answer the same list
        return array_values(array_filter(
            $this->medias->toArray(),
            static fn (GalleryMedia $media): bool => !$media->isDeleted() && !$media->isHidden()
        ));
    }

    // Where the next media of this gallery lands: after everything it already holds, so neither a batch upload (see GalleryMediaFactory) nor a move (see GalleryMediaMover) ever reorders the medias that were there before it
    // The trash is left out, exactly as the grid's own renumbering leaves it out (see GalleryCategoryCrudController::saveMediasLayout): a media an admin took off the site still holds the rank it had, and counting it would start the next batch past a rank nothing occupies - the very gap emptying the trash was meant to close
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

    // Lays what a language says over the texts this row was written with, for the render being built and no longer than that - only GalleryTranslator calls it, and only on the front, a form screen having to go on reading the row
    /** @param array<string, string|null> $values field => value */
    public function setTranslated(array $values): void
    {
        $this->translated = $values;
    }

    // The text the row itself carries, whatever language is being rendered - what a language screen offers as the thing to translate, and what tells an untouched field from a written one (see GalleryTranslator)
    public function getUntranslated(string $field): ?string
    {
        return match ($field) {
            'title' => $this->title,
            'summarySocialNetwork' => $this->summarySocialNetwork,
            default => null,
        };
    }
}
