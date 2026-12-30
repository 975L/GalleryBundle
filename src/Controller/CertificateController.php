<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Controller;

use c975L\GalleryBundle\Repository\GalleryPrintCopyRepository;
use c975L\GalleryBundle\Service\GalleryCertificateService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

// Public check of a numbered print, without buyer data; printed on paper, so outside the configurable prefix and style to keep working after renames
class CertificateController extends AbstractController
{
    public function __construct(
        private readonly GalleryPrintCopyRepository $copyRepository,
        private readonly GalleryCertificateService $certificateService,
    ) {
    }

    #[Route('/certificate/{certificate}', name: 'gallery_print_certificate', methods: ['GET'])]
    public function certificate(string $certificate): Response
    {
        $copy = $this->copyRepository->findByCertificate($certificate);

        // An unknown token and an unsold number get the same answer, as saying more would help a forger
        if (null === $copy || null === $copy->getNumber()) {
            throw new NotFoundHttpException();
        }

        return $this->render('@c975LGallery/print/certificate-check.html.twig', [
            'copy' => $copy,
            'media' => $copy->getMedia(),
            'verificationUrl' => $this->certificateService->getVerificationUrl($copy),
        ]);
    }
}
