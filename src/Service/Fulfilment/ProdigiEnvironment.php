<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service\Fulfilment;

use c975L\ConfigBundle\Service\ConfigServiceInterface;

// Picks live or sandbox endpoint and key, separate accounts holding separate secrets, shared by driver and catalogue
class ProdigiEnvironment
{
    private const string ENDPOINT = 'https://api.prodigi.com/v4.0';

    private const string SANDBOX_ENDPOINT = 'https://api.sandbox.prodigi.com/v4.0';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // Whether calls go to the sandbox, which is a whole account and not a mode: orders placed there are acknowledged and never printed
    public function isSandbox(): bool
    {
        return true === $this->configService->get('gallery-print-sandbox');
    }

    public function getEndpoint(): string
    {
        return $this->isSandbox() ? self::SANDBOX_ENDPOINT : self::ENDPOINT;
    }

    // Secret of the selected account, or null if unfilled, never the other account's
    public function getApiKey(): ?string
    {
        $key = $this->configService->get($this->isSandbox() ? 'gallery-print-api-key-test' : 'gallery-print-api-key');

        return \is_string($key) && '' !== $key ? $key : null;
    }
}
