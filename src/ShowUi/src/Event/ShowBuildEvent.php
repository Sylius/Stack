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

namespace Sylius\ShowUi\Event;

use Sylius\ShowUi\Builder\ShowBuilder;

/**
 * Dispatched once a show definition has been built, before auto fields are resolved.
 * Listeners can add, remove, reorder or alter elements (e.g. from another bundle).
 */
final class ShowBuildEvent
{
    public function __construct(
        private readonly string $name,
        private readonly ShowBuilder $show,
        private readonly object $resource,
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getShow(): ShowBuilder
    {
        return $this->show;
    }

    public function getResource(): object
    {
        return $this->resource;
    }
}
