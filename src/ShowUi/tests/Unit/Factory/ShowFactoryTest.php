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

namespace Tests\Sylius\ShowUi\Unit\Factory;

use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Sylius\ShowUi\Builder\ShowBuilder;
use Sylius\ShowUi\DefaultShow\DefaultShowProviderInterface;
use Sylius\ShowUi\Event\ShowBuildEvent;
use Sylius\ShowUi\Exception\ShowNotFoundException;
use Sylius\ShowUi\Factory\ShowFactory;
use Sylius\ShowUi\Guesser\AutoFieldResolver;
use Sylius\ShowUi\Guesser\ChainFieldGuesser;
use Sylius\ShowUi\Guesser\NameFieldGuesser;
use Sylius\ShowUi\Model\Field\BooleanField;
use Sylius\ShowUi\Registry\ShowRegistry;
use Symfony\Component\DependencyInjection\ServiceLocator;

/**
 * @internal
 */
final class ShowFactoryTest extends TestCase
{
    public function testShowDefinitionsWinOverTheDefaultShow(): void
    {
        $factory = $this->createFactory(['app_resource' => FactoryResource::class], $this->createDefaultShowProvider());

        self::assertSame('app_resource', $factory->create(new FactoryResource())->getName());
    }

    public function testTheDefaultShowIsUsedForResourcesWithoutShowDefinition(): void
    {
        $events = [];
        $dispatcher = $this->createStub(EventDispatcherInterface::class);
        $dispatcher->method('dispatch')->willReturnCallback(static function (object $event) use (&$events): object {
            $events[] = $event;

            return $event;
        });

        $factory = $this->createFactory([], $this->createDefaultShowProvider(), $dispatcher);
        $resource = new FactoryResource();

        self::assertTrue($factory->supports($resource));
        self::assertFalse($factory->supports(new \stdClass()));

        $show = $factory->create($resource);

        self::assertSame('default', $show->getName());
        // Auto fields of the default show are guessed like in show definitions.
        self::assertInstanceOf(BooleanField::class, $show->getChild('isActive'));

        self::assertCount(1, $events);
        self::assertInstanceOf(ShowBuildEvent::class, $events[0]);
        self::assertSame('default', $events[0]->getName());
        self::assertSame($show, $events[0]->getShow());
    }

    public function testTheDefaultShowIsNotUsedForAnExplicitName(): void
    {
        $factory = $this->createFactory([], $this->createDefaultShowProvider());

        self::assertFalse($factory->supports(new FactoryResource(), 'unknown'));

        $this->expectException(ShowNotFoundException::class);

        $factory->create(new FactoryResource(), 'unknown');
    }

    public function testResourcesWithoutShowAreRejectedWithoutDefaultShow(): void
    {
        $factory = $this->createFactory([]);

        self::assertFalse($factory->supports(new FactoryResource()));

        $this->expectException(ShowNotFoundException::class);

        $factory->create(new FactoryResource());
    }

    /**
     * @param array<string, class-string> $resourceClasses
     */
    private function createFactory(array $resourceClasses, ?DefaultShowProviderInterface $defaultShowProvider = null, ?EventDispatcherInterface $dispatcher = null): ShowFactory
    {
        $shows = array_map(
            static fn (): \Closure => static fn (): callable => static function (ShowBuilder $show): void {},
            $resourceClasses,
        );

        return new ShowFactory(
            new ShowRegistry(new ServiceLocator($shows), $resourceClasses),
            new AutoFieldResolver(new ChainFieldGuesser([new NameFieldGuesser()])),
            $dispatcher,
            $defaultShowProvider,
        );
    }

    private function createDefaultShowProvider(): DefaultShowProviderInterface
    {
        return new class() implements DefaultShowProviderInterface {
            public function supports(string $resourceClass): bool
            {
                return FactoryResource::class === $resourceClass;
            }

            public function provide(string $resourceClass): ShowBuilder
            {
                return ShowBuilder::create('default')->withFields('isActive');
            }
        };
    }
}

final class FactoryResource
{
}
