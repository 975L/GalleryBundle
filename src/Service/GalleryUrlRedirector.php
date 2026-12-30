<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use c975L\ConfigBundle\Entity\Redirect;
use c975L\ConfigBundle\Repository\RedirectRepository;
use Doctrine\ORM\EntityManagerInterface;

// Keeps renamed urls reachable and deleted ones answering 410 through ConfigBundle's Redirect, for categories and medias
class GalleryUrlRedirector
{
    public function __construct(
        private readonly RedirectRepository $redirectRepository,
    ) {
    }

    // One row per old url, reused on a further rename instead of piling up - the redirect is persisted, not flushed, the caller being in the middle of saving the very entity that moved
    public function record(EntityManagerInterface $entityManager, string $fromPath, string $toUrl): void
    {
        if ($fromPath === $toUrl) {
            return;
        }

        // A rename back would make two rows loop, and a surviving wildcard would capture every url below the freed slug
        foreach ([$toUrl, $toUrl . '/*'] as $reversePath) {
            $reverseRedirect = $this->redirectRepository->findOneByFromPath($reversePath);
            if (null !== $reverseRedirect) {
                $entityManager->remove($reverseRedirect);
            }
        }

        $redirect = $this->redirectRepository->findOneByFromPath($fromPath) ?? new Redirect()->setFromPath($fromPath);

        // Lifts a previous 410 on the row, as destination plus gone flag fails validation and would resolve to 410
        $entityManager->persist($redirect->setToUrl($toUrl)->setPermanent(true)->setGone(false));
    }

    // A deleted url gets 410 so it leaves indexes quickly, reusing the same row per url as record()
    public function recordGone(EntityManagerInterface $entityManager, string $path): void
    {
        // Rows redirecting to this url are turned into the same 410, avoiding a chain the health check flags
        foreach ($this->redirectRepository->findByToUrl($path) as $redirect) {
            $entityManager->persist($redirect->setToUrl(null)->setGone(true));
        }

        $redirect = $this->redirectRepository->findOneByFromPath($path) ?? new Redirect()->setFromPath($path);

        $entityManager->persist($redirect->setToUrl(null)->setGone(true));
    }

    // Removes a url tree with the path and one wildcard row instead of one per media
    public function recordGoneTree(EntityManagerInterface $entityManager, string $path): void
    {
        $wildcard = $path . '/*';

        // Drops earlier rename rows under the path that would still redirect to a 410, keeping those pointing outside the tree
        foreach ($this->redirectRepository->findByFromPathPrefix($path . '/') as $redirect) {
            $toUrl = $redirect->getToUrl();

            if ($wildcard !== $redirect->getFromPath() && (null === $toUrl || $toUrl === $path || str_starts_with($toUrl, $path . '/'))) {
                $entityManager->remove($redirect);
            }
        }

        $this->recordGone($entityManager, $path);
        $this->recordGone($entityManager, $wildcard);
    }

    // Lifts a gone row when its url is created again, leaving deliberate redirects for record() to rewrite
    public function release(EntityManagerInterface $entityManager, string $path): void
    {
        $redirect = $this->redirectRepository->findOneByFromPath($path);

        if (null !== $redirect && $redirect->isGone()) {
            $entityManager->remove($redirect);
        }
    }
}
