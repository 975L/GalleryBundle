<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\GalleryBundle\Tests\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\GalleryBundle\Entity\GalleryCategory;
use c975L\GalleryBundle\Entity\GalleryMedia;
use c975L\GalleryBundle\Entity\GalleryPrintFormat;
use c975L\GalleryBundle\Entity\GalleryPrintOrder;
use c975L\GalleryBundle\Mcp\GalleryAdminTools;
use c975L\GalleryBundle\Mcp\GalleryMediaTools;
use c975L\GalleryBundle\Mcp\GalleryPrintTools;
use c975L\GalleryBundle\Mcp\GalleryRows;
use c975L\GalleryBundle\Repository\GalleryCategoryRepository;
use c975L\GalleryBundle\Service\GalleryEditions;
use c975L\GalleryBundle\Service\GalleryMediaMover;
use c975L\GalleryBundle\Service\GalleryTrash;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

// The gallery tools added for every screen: refused without the role of their screen, the administrator's gestures going through the services the screens use
class GalleryToolsTest extends TestCase
{
    private GalleryCategory $category;

    private GalleryMedia $media;

    protected function setUp(): void
    {
        $this->category = new GalleryCategory()->setTitle('item-1')->setSlug('item-1');
        $this->media = new GalleryMedia()->setTitle('item-2')->setSlug('item-2')->setCategory($this->category);
    }

    // An account editing nothing is refused every tool, an editor every administrator's tool
    public function testRefusals(): void
    {
        $none = $this->rows([]);
        $editor = $this->rows(['site-role-editor']);
        foreach ([$none, $editor] as $rows) {
            $admin = $this->admin($rows);
            $this->assertRefused(static fn (): array => $admin->visibility('gallery', 1, true));
            $this->assertRefused(static fn (): array => $admin->trash('media', 2));
            $this->assertRefused(static fn (): array => $admin->trashed());
            $this->assertRefused(static fn (): array => $admin->restore('gallery', 1));
            $this->assertRefused(static fn (): array => $admin->purge('gallery', 1));
            $this->assertRefused(static fn (): array => $admin->sale(2, true));
            $this->assertRefused(fn (): array => $this->prints($rows)->sale(1, 1500));
            $this->assertRefused(fn (): array => $this->prints($rows)->release(1));
        }
        $media = new GalleryMediaTools($none, $this->createStub(GalleryMediaMover::class), $this->entityManager());
        $this->assertRefused(static fn (): array => $media->license(1, 'reserved'));
        $this->assertRefused(static fn (): array => $media->settings(2, true));
        $this->assertRefused(fn (): array => $this->prints($none)->formats());
        $this->assertRefused(fn (): array => $this->prints($none)->saveFormat(null, ['label' => 'item-3']));
        $this->assertRefused(fn (): array => $this->prints($none)->orders());
    }

    // A media hidden, a gallery put in the trash through the screens' own service, "Non classé" kept
    public function testVisibilityAndTrash(): void
    {
        $trash = $this->createMock(GalleryTrash::class);
        $trash->expects($this->once())->method('trashMedias');
        $trash->method('trashCategory')->willReturn(false);
        $admin = $this->admin($this->rows(), $trash);

        $this->assertTrue($admin->visibility('media', 2, true)['hidden']);
        $admin->trash('media', 2);
        $this->assertStringContainsString('Non classé', $this->refusal(static fn (): array => $admin->trash('gallery', 1)));
        $this->assertStringContainsString('gallery or media', $this->refusal(static fn (): array => $admin->trash('album', 1)));
    }

    // Only a row of the trash is restored or purged
    public function testRestoreAndPurge(): void
    {
        $this->media->setIsDeleted(true);
        $trash = $this->createMock(GalleryTrash::class);
        $trash->expects($this->once())->method('restoreMedias');
        $trash->expects($this->once())->method('purgeMedias');
        $admin = $this->admin($this->rows(), $trash);

        $admin->restore('media', 2);
        $admin->purge('media', 2);
        $this->assertStringContainsString('No gallery 1 in the trash', $this->refusal(static fn (): array => $admin->purge('gallery', 1)));
    }

    // An edition announced once, a later change refused
    public function testSale(): void
    {
        $editions = $this->createStub(GalleryEditions::class);
        $editions->method('settle')->willReturn(true, false);
        $admin = $this->admin($this->rows(), editions: $editions);

        $this->assertTrue($admin->sale(2, true, 30)['printable']);
        $this->assertStringContainsString('announced', $this->refusal(static fn (): array => $admin->sale(2, editionSize: 40)));
    }

    // A license among those offered, a media moved through the mover only when its gallery changes
    public function testLicenseAndSettings(): void
    {
        $mover = $this->createMock(GalleryMediaMover::class);
        $mover->expects($this->never())->method('move');
        $tools = new GalleryMediaTools($this->rows(), $mover, $this->entityManager());

        $this->assertSame('reserved', $tools->license(1, 'reserved')['license']);
        $this->assertStringContainsString('The license is one of', $this->refusal(static fn (): array => $tools->license(1, 'public')));
        $tools->settings(2, true, ' https://example.com ', 4, 1);
        $this->assertTrue($this->media->isRightsReserved());
        $this->assertSame('https://example.com', $this->media->getExternalUrl());
        $this->assertSame(4, $this->media->getPosition());
    }

    // A move to an automatic gallery refused before anything of the media changes
    public function testSettingsRefuseAutomaticGallery(): void
    {
        $this->category->setAutomaticKind(GalleryCategory::AUTOMATIC_LATEST);
        $mover = $this->createMock(GalleryMediaMover::class);
        $mover->expects($this->never())->method('move');
        $tools = new GalleryMediaTools($this->rows(), $mover, $this->entityManager());

        $this->assertStringContainsString('automatic', $this->refusal(static fn (): array => $tools->settings(2, true, gallery: 1)));
        $this->assertFalse($this->media->isRightsReserved());
    }

    // A media moved to another gallery through the mover, the rank given then applied in the arrival gallery
    public function testSettingsMove(): void
    {
        $this->media->setCategory(new GalleryCategory()->setTitle('item-3')->setSlug('item-3'));
        $mover = $this->createMock(GalleryMediaMover::class);
        $mover->expects($this->once())->method('move')->willReturnCallback(function (EntityManagerInterface $entityManager, array $medias, GalleryCategory $target): int {
            $medias[0]->setCategory($target)->setPosition(9);

            return 1;
        });
        $tools = new GalleryMediaTools($this->rows(), $mover, $this->entityManager());

        $tools->settings(2, position: 0, gallery: 1);
        $this->assertSame($this->category, $this->media->getCategory());
        $this->assertSame(0, $this->media->getPosition());
    }

    // A new format waits unoffered, an unknown field refused, the price an administrator's
    public function testFormats(): void
    {
        $prints = $this->prints($this->rows());
        $this->assertFalse($prints->saveFormat(null, ['label' => 'item-3', 'widthCm' => '30'])['published']);
        $this->assertStringContainsString('among slug', $this->refusal(static fn (): array => $prints->saveFormat(null, ['colour' => 'red'])));
        $this->assertSame(1500, $prints->sale(1, 1500, published: true)['price']);
        $this->assertStringContainsString('administrator', $this->refusal(fn (): array => $this->prints($this->rows(['site-role-editor']))->saveFormat(1, ['sku' => 'item-4'])));
    }

    // Only a pending or failed order is sent again, and then it is dispatched
    public function testRelease(): void
    {
        $order = new GalleryPrintOrder()->setState(GalleryPrintOrder::STATE_FAILED);
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects($this->once())->method('dispatch')->willReturnCallback(static fn (object $message): Envelope => new Envelope($message));
        $prints = new GalleryPrintTools($this->rows(), $this->entityManager($order), $bus);

        $this->assertSame(GalleryPrintOrder::STATE_PENDING, $prints->release(1)['state']);
        $order->setState(GalleryPrintOrder::STATE_SHIPPED);
        $this->assertStringContainsString('pending or failed', $this->refusal(static fn (): array => $prints->release(1)));
    }

    // The administrator's tools over the gallery and media of the test
    private function admin(GalleryRows $rows, ?GalleryTrash $trash = null, ?GalleryEditions $editions = null): GalleryAdminTools
    {
        return new GalleryAdminTools($rows, $trash ?? $this->createStub(GalleryTrash::class), $editions ?? $this->createStub(GalleryEditions::class), $this->createStub(GalleryCategoryRepository::class), $this->entityManager());
    }

    // The print tools over a format and the order given
    private function prints(GalleryRows $rows): GalleryPrintTools
    {
        return new GalleryPrintTools($rows, $this->entityManager(), $this->createStub(MessageBusInterface::class));
    }

    // The rows of an account holding the role entries given
    /** @param list<string> $roles */
    private function rows(array $roles = ['site-role-editor', 'site-role-admin']): GalleryRows
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): string => 'ROLE_' . $key);
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturnCallback(static fn (string $role): bool => \in_array(substr($role, 5), $roles, true));
        $validator = $this->createStub(ValidatorInterface::class);
        $validator->method('validate')->willReturn(new ConstraintViolationList());

        return new GalleryRows($this->entityManager(), new McpGuard($security, $configService, $validator));
    }

    // An entity manager finding the gallery as 1, the media as 2, a print format as 1 and the order given as 1
    private function entityManager(?GalleryPrintOrder $order = null): EntityManagerInterface
    {
        $format = new GalleryPrintFormat();
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('find')->willReturnCallback(fn (string $class, mixed $id): ?object => match ([$class, $id]) {
            [GalleryCategory::class, 1] => $this->category,
            [GalleryMedia::class, 2] => $this->media,
            [GalleryPrintFormat::class, 1] => $format,
            [GalleryPrintOrder::class, 1] => $order,
            default => null,
        });

        return $entityManager;
    }

    // A call refused as a tool error
    private function assertRefused(callable $call): void
    {
        $this->assertNotSame('', $this->refusal($call));
    }

    // The message of the refusal a call ends on, the test failed when it ends on none
    private function refusal(callable $call): string
    {
        try {
            $call();
        } catch (ToolCallException $exception) {
            return $exception->getMessage();
        }

        $this->fail('The call was not refused.');
    }
}
