<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Entity;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\GalleryBundle\Repository\GalleryMediaRepository;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Contract\TrashableInterface;
use c975L\UiBundle\Contract\VichMediaNamableInterface;
use c975L\UiBundle\Contract\VichMultiSizeImageInterface;
use c975L\UiBundle\Contract\VichOriginalKeepableInterface;
use c975L\UiBundle\Contract\VichWatermarkableInterface;
use c975L\UiBundle\Entity\Trait\TrashableTrait;
use c975L\UiBundle\Video\VideoPlatform;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

// Target sizes for UiBundle's VichImageResizeListener, which names and resizes; the slug is unique only within its category
#[ORM\Entity(repositoryClass: GalleryMediaRepository::class)]
#[ORM\Table(name: 'gallery_media')]
#[ORM\UniqueConstraint(name: 'gallery_media_category_slug', columns: ['category_id', 'slug'])]
// The latest additions gallery orders the whole table by addition date, this index avoiding a full scan on large libraries
#[ORM\Index(name: 'gallery_media_created_at', columns: ['created_at'])]
#[Vich\Uploadable]
class GalleryMedia implements TrashableInterface, VichMultiSizeImageInterface, VichMediaNamableInterface, VichOriginalKeepableInterface, VichWatermarkableInterface, TranslatedRowInterface
{
    // Media trash independent of the category's, so restoring a category returns exactly the medias that were showing
    use TrashableTrait;

    // Kept originals go outside public/, never served, only used to re-process a media without re-upload
    public const ORIGINAL_DIRECTORY = 'private';

    // The only directory this bundle writes in, against which an import checks the archived names (see GalleryImportProvider)
    public const MEDIA_DIRECTORY = 'medias/gallery';

    // Medium is the stored file, with thumbnail and highres siblings; thumbnails cap the longest side at 600 so a cropped 3:2 still fills a 2x screen tile
    public const MEDIUM_WIDTH = 1024;
    public const HIGHRES_WIDTH = 2048;
    public const THUMBNAIL_SIZE = 600;

    // Every entry has an uploaded image for the grid and video poster; the type only decides whether it or an embed shows when opened
    public const MEDIA_TYPE_IMAGE = 'image';

    // A video on an undeclared host, framed exactly as pasted in landscape, nothing being known beyond the url an admin vouched for
    public const MEDIA_TYPE_EMBED = 'embed';

    // A self-hosted video file, no third party or consent, at the cost of storage and bandwidth, alongside embeds rather than replacing them
    public const MEDIA_TYPE_VIDEO = 'video';

    // The three formats every browser's <video> can play, which is also what the upload field accepts - the same list UiBundle's own "video" block declares
    public const VIDEO_MIME_TYPES = ['video/mp4', 'video/webm', 'video/ogg'];

    // The longest title root a batch or a move numbers its medias from, the rank and its space fitting under the title's 255
    public const int TITLE_ROOT_MAX_LENGTH = 240;

    // The largest limited edition a photograph can announce, each number being a row written when the edition opens
    public const int EDITION_MAX_SIZE = 100;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: GalleryCategory::class, inversedBy: 'medias')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?GalleryCategory $category = null;

    // Reuses UiBundle's own "block_media" mapping (same UiMediaNamer, same storage) rather than declaring a new one - see GalleryMedia::getVichMediaPath() for where this actually lands on disk
    #[Vich\UploadableField(
        mapping: 'block_media',
        fileNameProperty: 'filename',
        size: 'size',
        mimeType: 'mimeType'
    )]
    private ?File $file = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $filename = null;

    #[ORM\Column(nullable: true)]
    private ?int $size = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $mimeType = null;

    // Self-hosted video mapped like the image so it shares folder and name root, keeping its extension; on this entity as it is this entry's file
    #[Vich\UploadableField(
        mapping: 'block_media',
        fileNameProperty: 'videoFilename',
        size: 'videoSize',
        mimeType: 'videoMimeType'
    )]
    private ?File $videoFile = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $videoFilename = null;

    #[ORM\Column(nullable: true)]
    private ?int $videoSize = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $videoMimeType = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column]
    private int $position = 0;

    // Screen name, alt text and slug source in one field, so retouching it updates all three
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $title = null;

    // Free text caption under the photograph, only written by an admin, none rendered when empty
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    // Public url set once at creation and never recomputed from the title; only editing the slug moves it, recorded as a redirect
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $slug = null;

    // Path of the kept original under ORIGINAL_DIRECTORY, null when none, written by VichImageResizeListener
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $originalFilename = null;

    // Not a column: the upload screen's checkbox, handed to the listener, as originalFilename already tells whether an original was kept
    private bool $keepOriginal = false;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $credits = null;

    // Site-specific media fields in one JSON payload, so no migration per app; anything filtered, sorted or joined on stays a real column
    /** @var array<string, mixed>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $data = null;

    // Derived from the url by setExternalUrl() alone: a declared platform, "embed" for an undeclared player, "image" without url
    #[ORM\Column(length: 20, options: ['default' => self::MEDIA_TYPE_IMAGE])]
    #[Assert\Length(max: 20)]
    private string $mediaType = self::MEDIA_TYPE_IMAGE;

    // Canonical privacy-first embed url stored whole so any platform works; length constraint turns overlong urls into a form error; no TLD required
    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Length(max: 500)]
    #[Assert\Url(protocols: ['http', 'https'], requireTld: false)]
    private ?string $externalUrl = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $rightsReserved = false;

    // Hidden from public pages but kept in back-office, deliberately separate from printable since "do not show" and "for sale" are distinct
    #[ORM\Column(options: ['default' => false])]
    private bool $hidden = false;

    // Marks the photograph as offered as a print; sizes and prices belong to the print catalogue
    #[ORM\Column(options: ['default' => false])]
    private bool $printable = false;

    // Limited edition size across all formats, null if open, frozen once prints are sold since raising an announced edition is forgery
    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 1, max: self::EDITION_MAX_SIZE)]
    private ?int $editionSize = null;

    // Unmapped watermark choice, asked only when a file is stored since the signature is burned into pixels; a null corner takes the site-wide one
    private bool $watermark = false;
    private ?string $watermarkPosition = null;

    // "SET NULL" and not the default: this only records who created the media, and deleting that account must not be blocked by it
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?UserInterface $user = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    // Unmapped translation overlay for the rendered language, so Doctrine never writes it over the original text; set only by GalleryTranslator
    /** @var array<string, string|null>|null */
    private ?array $translated = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCategory(): ?GalleryCategory
    {
        return $this->category;
    }

    public function setCategory(?GalleryCategory $category): self
    {
        $this->category = $category;

        return $this;
    }

    public function getFile(): ?File
    {
        return $this->file;
    }

    public function setFile(?File $file): void
    {
        $this->file = $file;
        if (null !== $file) {
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    public function getFilename(): ?string
    {
        return $this->filename;
    }

    public function setFilename(?string $filename): self
    {
        $this->filename = $filename;

        return $this;
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function setSize(?int $size): self
    {
        $this->size = $size;

        return $this;
    }

    public function getMimeType(): ?string
    {
        return $this->mimeType;
    }

    public function setMimeType(?string $mimeType): self
    {
        $this->mimeType = $mimeType;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(?int $position): self
    {
        $this->position = $position ?? 0;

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

    public function getDescription(): ?string
    {
        return $this->translated['description'] ?? $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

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

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): self
    {
        $this->slug = $slug;

        return $this;
    }

    public function getCredits(): ?string
    {
        return $this->credits;
    }

    public function setCredits(?string $credits): self
    {
        $this->credits = $credits;

        return $this;
    }

    public function isRightsReserved(): bool
    {
        return $this->rightsReserved;
    }

    public function setRightsReserved(?bool $rightsReserved): self
    {
        $this->rightsReserved = $rightsReserved ?? false;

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

    public function isPrintable(): bool
    {
        return $this->printable;
    }

    public function setPrintable(?bool $printable): self
    {
        $this->printable = $printable ?? false;

        return $this;
    }

    public function getEditionSize(): ?int
    {
        return $this->editionSize;
    }

    public function setEditionSize(?int $editionSize): self
    {
        $this->editionSize = $editionSize;

        return $this;
    }

    // A limited numbered edition, which takes the checkout path with a register to reserve from and a certificate to issue
    public function isLimitedEdition(): bool
    {
        return null !== $this->editionSize;
    }

    // Never set by hand: the type is what the media turned out to carry, so this list is only ever read - by the badge naming a video in the grid, and by whoever styles a player after its platform
    public static function mediaTypes(): array
    {
        return [self::MEDIA_TYPE_IMAGE, self::MEDIA_TYPE_VIDEO, ...VideoPlatform::values(), self::MEDIA_TYPE_EMBED];
    }

    public function getMediaType(): string
    {
        return $this->mediaType;
    }

    public function getExternalUrl(): ?string
    {
        return $this->externalUrl;
    }

    // Recognized urls are stored as privacy-first embeds, others kept as pasted; non http(s) is dropped here since imports bypass the form
    public function setExternalUrl(?string $externalUrl): self
    {
        $externalUrl = null !== $externalUrl ? trim($externalUrl) : null;
        $this->externalUrl = null !== $externalUrl && 1 === preg_match('#^https?://#i', $externalUrl)
            ? (VideoPlatform::resolve($externalUrl)?->embedUrl() ?? $externalUrl)
            : null;

        return $this->refreshMediaType();
    }

    public function getVideoFile(): ?File
    {
        return $this->videoFile;
    }

    public function setVideoFile(?File $videoFile): void
    {
        $this->videoFile = $videoFile;
        if (null !== $videoFile) {
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    public function getVideoFilename(): ?string
    {
        return $this->videoFilename;
    }

    // Written by Vich once the upload is stored, and by an admin removing it - either way it is what decides the media carries a video of its own, hence the type being refreshed from here
    public function setVideoFilename(?string $videoFilename): self
    {
        $this->videoFilename = '' !== $videoFilename ? $videoFilename : null;

        return $this->refreshMediaType();
    }

    public function getVideoSize(): ?int
    {
        return $this->videoSize;
    }

    public function setVideoSize(?int $videoSize): self
    {
        $this->videoSize = $videoSize;

        return $this;
    }

    public function getVideoMimeType(): ?string
    {
        return $this->videoMimeType;
    }

    public function setVideoMimeType(?string $videoMimeType): self
    {
        $this->videoMimeType = $videoMimeType;

        return $this;
    }

    // Carries a player of some kind - the still stays what the grid shows either way (see Gallery:Media)
    public function isVideo(): bool
    {
        return self::MEDIA_TYPE_IMAGE !== $this->mediaType;
    }

    // Played by the browser itself, from the site's own file: no third party, so no consent to ask and nothing to frame
    public function isSelfHostedVideo(): bool
    {
        return null !== $this->videoFilename;
    }

    // Only when there is no file of the site's own: a media carrying both plays its own copy, an url left over from before it was uploaded not being a reason to send the visitor to a third party
    public function getEmbedUrl(): ?string
    {
        return $this->isSelfHostedVideo() ? null : $this->externalUrl;
    }

    // Player shape reserved before loading, portrait for phone platforms, landscape for unknown ones
    public function getAspectRatio(): string
    {
        return VideoPlatform::tryFrom($this->mediaType)?->aspectRatio() ?? '16 / 9';
    }

    // Type is derived so it cannot contradict the content, the site's own file winning over a pasted url
    private function refreshMediaType(): self
    {
        if (null !== $this->videoFilename) {
            $this->mediaType = self::MEDIA_TYPE_VIDEO;

            return $this;
        }

        if (null === $this->externalUrl) {
            $this->mediaType = self::MEDIA_TYPE_IMAGE;

            return $this;
        }

        $this->mediaType = VideoPlatform::resolve($this->externalUrl)?->platform->value ?? self::MEDIA_TYPE_EMBED;

        return $this;
    }

    public function getUser(): ?UserInterface
    {
        return $this->user;
    }

    public function setUser(?UserInterface $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getImageWidth(): int
    {
        return self::MEDIUM_WIDTH;
    }

    public function getThumbnailSize(): int
    {
        return self::THUMBNAIL_SIZE;
    }

    public function getHighresWidth(): int
    {
        return self::HIGHRES_WIDTH;
    }

    // Asked when a file is put on the media and not remembered, a replacement being a new upload
    public function wantsWatermark(): bool
    {
        return $this->watermark;
    }

    public function setWatermark(bool $watermark): self
    {
        $this->watermark = $watermark;

        return $this;
    }

    public function getWatermarkPosition(): ?string
    {
        return $this->watermarkPosition;
    }

    // Anything but one of the four corners is stored as none at all, which takes the site-wide setting - the value comes from a form choice, and a corner nobody named is not a corner
    public function setWatermarkPosition(?string $position): self
    {
        $this->watermarkPosition = in_array($position, VichWatermarkableInterface::POSITIONS, true) ? $position : null;

        return $this;
    }

    // File named after the slug known at upload, without using the id (unassigned at prePersist); renames keep files and imports keep exported names
    public function getVichMediaPath(): string
    {
        $categorySlug = $this->getCategory()?->getSlug() ?? 'uncategorized';

        return self::MEDIA_DIRECTORY . '/' . $categorySlug . '/' . ($this->slug ?? 'media');
    }

    // Sibling files generated alongside the stored (medium) one - see UiBundle's VichImageResizeListener::processMultiSizeDerivatives()
    public function getThumbnailFilename(): ?string
    {
        return $this->deriveFilename('-thumb');
    }

    public function getHighresFilename(): ?string
    {
        return $this->deriveFilename('-highres');
    }

    public function getOriginalFilename(): ?string
    {
        return $this->originalFilename;
    }

    public function setOriginalFilename(?string $filename): void
    {
        $this->originalFilename = $filename;
    }

    // Asked for by the batch that created the media, or already true of a media whose file is being replaced: an original kept once goes on being kept, the checkbox only ever being answered at upload time
    public function getOriginalDirectory(): ?string
    {
        return $this->keepOriginal || null !== $this->originalFilename ? self::ORIGINAL_DIRECTORY : null;
    }

    public function setKeepOriginal(bool $keepOriginal): self
    {
        $this->keepOriginal = $keepOriginal;

        return $this;
    }

    // Not derived like thumbnail and highres, as the original keeps the upload's extension rather than the forced webp
    private function deriveFilename(string $suffix): ?string
    {
        if (null === $this->filename) {
            return null;
        }

        return preg_replace('/(\.[^.\/]+)$/', $suffix . '$1', $this->filename);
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
            'description' => $this->description,
            default => null,
        };
    }
}
