<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use Symfony\Component\HttpFoundation\Request;

// Upload limits, as php silently truncates past them, stated up front; ini values injectable for tests
class UploadLimits
{
    // Per-file validator ceiling, in bytes since Symfony reads "20M" as decimal and php.ini as binary
    public const MAX_FILE_SIZE = 20 * 1024 ** 2;

    // Bundle cap on files per batch, as each is decoded and resized three times in one request on shared hosting
    public const MAX_FILES = 100;

    public function __construct(
        private readonly ?string $maxFileUploads = null,
        private readonly ?string $uploadMaxFilesize = null,
        private readonly ?string $postMaxSize = null,
    ) {
    }

    // How many files one submission may carry: php's max_file_uploads (20 in a default install) or this bundle's own, whichever is smaller
    public function getMaxFiles(): int
    {
        return max(1, min((int) ($this->maxFileUploads ?? \ini_get('max_file_uploads')), self::MAX_FILES));
    }

    // The smaller of php's own per-file ceiling and this bundle's: raising one without the other changes nothing
    public function getMaxFileSize(): int
    {
        return min(
            $this->toBytes((string) ($this->uploadMaxFilesize ?? \ini_get('upload_max_filesize'))),
            self::MAX_FILE_SIZE
        );
    }

    // Videos skip MAX_FILE_SIZE, only php's per-file limit applying, which managed hosting sets
    public function getMaxVideoFileSize(): int
    {
        return $this->toBytes((string) ($this->uploadMaxFilesize ?? \ini_get('upload_max_filesize')));
    }

    // Effective total batch limit, the smaller of post_max_size and count times per-file ceiling
    public function getMaxBatchSize(): int
    {
        return min(
            $this->toBytes((string) ($this->postMaxSize ?? \ini_get('post_max_size'))),
            $this->getMaxFiles() * $this->getMaxFileSize()
        );
    }

    // Past post_max_size php drops everything, so only Content-Length tells a truncated request from an empty one
    public function isTruncatedRequest(Request $request): bool
    {
        return $request->isMethod('POST')
            && [] === $request->request->all()
            && [] === $request->files->all()
            && $request->server->getInt('CONTENT_LENGTH') > 0
        ;
    }

    // The same figure in whole megabytes, which is how a ceiling is stated to the person about to hit it
    public function toMegabytes(int $bytes): int
    {
        return max(1, intdiv($bytes, 1024 ** 2));
    }

    // Converts a php.ini size like "20M" to bytes, "0" or empty meaning unlimited as PHP_INT_MAX
    private function toBytes(string $value): int
    {
        $value = trim($value);
        if ('' === $value || '0' === $value) {
            return \PHP_INT_MAX;
        }

        $number = (int) $value;
        $multiplier = match (strtoupper(substr($value, -1))) {
            'G' => 1024 ** 3,
            'M' => 1024 ** 2,
            'K' => 1024,
            default => 1,
        };

        return $number * $multiplier;
    }
}
