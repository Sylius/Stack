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

namespace Sylius\ShowUi\Factory;

use Psr\EventDispatcher\EventDispatcherInterface;
use Sylius\ShowUi\Builder\ShowBuilder;
use Sylius\ShowUi\DefaultShow\DefaultShowProviderInterface;
use Sylius\ShowUi\Event\ShowBuildEvent;
use Sylius\ShowUi\Exception\ShowNotFoundException;
use Sylius\ShowUi\Guesser\AutoFieldResolverInterface;
use Sylius\ShowUi\Registry\ShowRegistryInterface;

final class ShowFactory implements ShowFactoryInterface
{
    public function __construct(
        private readonly ShowRegistryInterface $registry,
        private readonly AutoFieldResolverInterface $autoFieldResolver,
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
        private readonly ?DefaultShowProviderInterface $defaultShowProvider = null,
    ) {
    }

    public function create(object $resource, ?string $name = null): ShowBuilder
    {
        $name ??= $this->registry->findNameFor($resource);

        if (null !== $name) {
            $show = ShowBuilder::create($name);
            ($this->registry->get($name))($show, $resource);
        } elseif ($this->supportsByDefault($resource)) {
            $show = $this->defaultShowProvider->provide($resource::class);
        } else {
            throw ShowNotFoundException::forResource($resource);
        }

        $this->eventDispatcher?->dispatch(new ShowBuildEvent($show->getName(), $show, $resource));

        $this->autoFieldResolver->resolve($show, $resource::class);

        return $show;
    }

    public function supports(object $resource, ?string $name = null): bool
    {
        if (null !== $name) {
            return $this->registry->has($name);
        }

        return null !== $this->registry->findNameFor($resource) || $this->supportsByDefault($resource);
    }

    /**
     * @phpstan-assert-if-true !null $this->defaultShowProvider
     */
    private function supportsByDefault(object $resource): bool
    {
        return null !== $this->defaultShowProvider && $this->defaultShowProvider->supports($resource::class);
    }
}
