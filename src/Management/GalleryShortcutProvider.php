<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Management;

use c975L\ConfigBundle\Management\ShortcutProviderInterface;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\GalleryBundle\Controller\Management\GalleryShortcutController;
use Symfony\Contracts\Translation\TranslatorInterface;

// Grouped with PaymentBundle and ShopBundle test switches, so live charges with no printing are not overlooked
class GalleryShortcutProvider implements ShortcutProviderInterface
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    public function getShortcuts(): array
    {
        // Offered whether or not the sale is open: the lab is put into rehearsal before the shop opens, so the first orders are test ones
        $enabled = $this->configService->getBool($this->configService->get('gallery-print-sandbox'));

        return [
            [
                'label' => $this->translator->trans(
                    $enabled ? 'label.print_test_mode_disable' : 'label.print_test_mode_enable',
                    [],
                    'gallery',
                ),
                'icon' => 'fas fa-vial',
                'route' => GalleryShortcutController::TOGGLE_ROUTE_PRINT_TEST_MODE,
                'active' => $enabled,
                'role' => $this->configService->get('site-role-admin'),
                'category' => ShortcutProviderInterface::CATEGORY_TOGGLE,
            ],
        ];
    }
}
