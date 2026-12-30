<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Service;

use c975L\GalleryBundle\Entity\GalleryPrintCopy;
use c975L\UiBundle\Contract\PdfGeneratorInterface;
use c975L\UiBundle\Model\QrCodeOptions;
use c975L\UiBundle\Service\QrCodeGenerator;
use Imagine\Gd\Imagine;
use Imagine\Image\Box;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// Certificate of authenticity as signed paper and checkable page, both only reading the rows and using PaymentBundle's PDF generator
class GalleryCertificateService
{
    public function __construct(
        private readonly PdfGeneratorInterface $pdfGenerator,
        private readonly QrCodeGenerator $qrCodeGenerator,
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // The sheet to print, sign and slip into an envelope. Null for an open edition, which has nothing to certify - a print without a number is not an original in any sense the word carries
    public function render(GalleryPrintCopy $copy): ?string
    {
        return $this->renderMany([$copy]);
    }

    // All certificates of an order in one document, one page each, so none is forgotten when signing
    /** @param list<GalleryPrintCopy> $copies */
    public function renderMany(array $copies): ?string
    {
        $numbered = [];

        foreach ($copies as $copy) {
            if (null !== $copy->getNumber() && null !== $copy->getCertificate()) {
                $url = $this->getVerificationUrl($copy);

                // Certificate data is read from the copy frozen at sale, only the reproduction coming from the photograph
                $numbered[] = [
                    'copy' => $copy,
                    'verificationUrl' => $url,
                    'qrCode' => null === $url ? null : $this->getQrCode($url),
                    'photo' => $this->getPhoto($copy),
                ];
            }
        }

        if ([] === $numbered) {
            return null;
        }

        return $this->pdfGenerator->render('@c975LGallery/print/certificate.html.twig', ['certificates' => $numbered]);
    }

    // How wide the reproduction is rendered before being inlined - a thumbnail on a sheet, not a print: past this it only weighs on a pdf nobody zooms into
    private const int PHOTO_WIDTH = 600;

    // Small jpeg data uri of the photo, since the pure-PDF engine cannot draw webp; null if gone, the certificate staying valid without it
    private function getPhoto(GalleryPrintCopy $copy): ?string
    {
        $filename = $copy->getMedia()?->getFilename();

        if (null === $filename) {
            return null;
        }

        $path = $this->projectDir . '/public/' . $filename;

        if (!is_file($path)) {
            return null;
        }

        try {
            $image = new Imagine()->open($path);
            $size = $image->getSize();

            if ($size->getWidth() > self::PHOTO_WIDTH) {
                $image = $image->resize(new Box(self::PHOTO_WIDTH, (int) round($size->getHeight() * self::PHOTO_WIDTH / $size->getWidth())));
            }

            return 'data:image/jpeg;base64,' . base64_encode($image->get('jpeg', ['jpeg_quality' => 80]));
        } catch (\Exception) {
            return null;
        }
    }

    // The verification address drawn as a qr code, inlined as a data uri since the pdf engine renders outside any request it could follow
    private function getQrCode(string $url): string
    {
        return $this->qrCodeGenerator->generate($url, new QrCodeOptions(size: 220, margin: 6))->getDataUri();
    }

    // What the qr code printed on the certificate points at, and the only address at which a number can be checked
    public function getVerificationUrl(GalleryPrintCopy $copy): ?string
    {
        $token = $copy->getCertificate();

        return null === $token ? null : $this->urlGenerator->generate(
            'gallery_print_certificate',
            ['certificate' => $token],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );
    }

    // Download filename from photo and rank, read live on purpose since it only names the admin's file
    public function getFilename(GalleryPrintCopy $copy): string
    {
        return sprintf('certificat-%s-%d-%d.pdf', $copy->getMedia()?->getSlug() ?? 'tirage', (int) $copy->getNumber(), (int) $copy->getMedia()?->getEditionSize());
    }
}
