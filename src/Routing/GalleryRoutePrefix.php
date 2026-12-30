<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Routing;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Component\Routing\Attribute\AsRoutingConditionService;
use Symfony\Contracts\Service\ResetInterface;

// Public route prefix read per request from "gallery-route-prefix", routes checking it in their condition to avoid swallowing other urls
#[AsRoutingConditionService(alias: self::ALIAS)]
class GalleryRoutePrefix implements ResetInterface
{
    public const ALIAS = 'gallery_route_prefix';

    public const PARAMETER = 'gallery_prefix';

    public const SLUG = 'gallery-route-prefix';

    public const DEFAULT = 'gallery';

    private ?string $prefix = null;

    public function __construct(
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // Read once per request, the listener and every route condition asking for it
    public function get(): string
    {
        return $this->prefix ??= $this->resolve();
    }

    // Empty prefix falls back to the default, else the category route would catch every single segment url
    private function resolve(): string
    {
        $prefix = trim((string) $this->configService->get(self::SLUG), " \t\n\r\0\x0B/");

        return '' === $prefix ? self::DEFAULT : $prefix;
    }

    // What the routes' condition calls: any other first segment simply doesn't match, and the router carries on with the rest of the site's routes
    public function matches(mixed $segment): bool
    {
        return is_string($segment) && $segment === $this->get();
    }

    // Dropped between two requests so a worker runtime (FrankenPHP, RoadRunner...) still picks up a prefix changed in the dashboard
    public function reset(): void
    {
        $this->prefix = null;
    }
}
