<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Tests\Sylius\ShowUi\Unit\DefaultShow;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Sylius\ShowUi\DefaultShow\DoctrineDefaultShowProvider;
use Sylius\ShowUi\Exception\ShowNotFoundException;
use Sylius\ShowUi\Model\Layout\Card;
use Sylius\ShowUi\Model\Layout\DetailsTable;
use Tests\Sylius\ShowUi\Unit\DefaultShow\Fixtures\Address;
use Tests\Sylius\ShowUi\Unit\DefaultShow\Fixtures\Book;
use Tests\Sylius\ShowUi\Unit\DefaultShow\Fixtures\TimestampedEntity;

require_once __DIR__ . '/Fixtures/Entities.php';

/**
 * @internal
 */
final class DoctrineDefaultShowProviderTest extends TestCase
{
    public function testItListsTheDisplayablePropertiesInDeclarationOrder(): void
    {
        $show = $this->createProvider()->provide(Book::class);

        self::assertSame('default:' . Book::class, $show->getName());

        $card = $show->getChild('general');
        self::assertInstanceOf(Card::class, $card);
        self::assertFalse($card->hasHeader());
        self::assertTrue($card->isFlush());

        $table = $card->getChild('properties');
        self::assertInstanceOf(DetailsTable::class, $table);

        // Skipped: the identifier, the to-one association without __toString(), the to-many association, the
        // embedded address, secrets and unmapped properties. Parent properties come last.
        self::assertSame(['title', 'category', 'secretary', 'enabled', 'createdAt'], array_keys($table->getAllChildren()));
    }

    public function testItSupportsEntitiesOnly(): void
    {
        $provider = $this->createProvider();

        self::assertTrue($provider->supports(Book::class));
        self::assertFalse($provider->supports(TimestampedEntity::class));
        self::assertFalse($provider->supports(Address::class));
        self::assertFalse($provider->supports(\stdClass::class));
        self::assertFalse((new DoctrineDefaultShowProvider(null))->supports(Book::class));
    }

    public function testItCannotProvideAShowForOtherClasses(): void
    {
        $this->expectException(ShowNotFoundException::class);

        $this->createProvider()->provide(\stdClass::class);
    }

    private function createProvider(): DoctrineDefaultShowProvider
    {
        $config = ORMSetup::createAttributeMetadataConfig([__DIR__ . '/Fixtures'], true);

        if (\PHP_VERSION_ID >= 80400 && method_exists($config, 'enableNativeLazyObjects')) {
            $config->enableNativeLazyObjects(true);
        } else {
            // Before PHP 8.4, the entity manager generates proxy classes: it needs a directory, even if no proxy is used.
            $config->setProxyDir(sys_get_temp_dir() . '/sylius_show_ui_proxies');
            $config->setProxyNamespace('Tests\Sylius\ShowUi\Proxies');
        }

        $manager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config);

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturnCallback(
            static fn (string $class): ?EntityManager => $manager->getMetadataFactory()->isTransient($class) ? null : $manager,
        );

        return new DoctrineDefaultShowProvider($registry);
    }
}
