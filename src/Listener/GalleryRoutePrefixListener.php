<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Listener;

use c975L\ConfigBundle\EventSubscriber\RedirectSubscriber;
use c975L\GalleryBundle\Routing\GalleryRoutePrefix;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;

// Sets the configured prefix in the request context so path() needs only the category, running before RedirectSubscriber whose error page renders links
#[AsEventListener(event: KernelEvents::REQUEST, priority: RedirectSubscriber::PRIORITY + 1)]
class GalleryRoutePrefixListener
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly GalleryRoutePrefix $routePrefix,
    ) {
    }

    // Puts the configured prefix in the router's context
    public function __invoke(RequestEvent $event): void
    {
        $context = $this->router->getContext();

        // A fragment renders inside a page whose context is already set, but the error page of a request aborted before this listener ran is a sub-request on an empty one
        if (!$event->isMainRequest() && $context->hasParameter(GalleryRoutePrefix::PARAMETER)) {
            return;
        }

        $context->setParameter(GalleryRoutePrefix::PARAMETER, $this->routePrefix->get());
    }
}
