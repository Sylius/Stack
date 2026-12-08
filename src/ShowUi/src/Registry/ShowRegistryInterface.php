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

namespace Sylius\ShowUi\Registry;

use Sylius\ShowUi\Builder\ShowBuilder;
use Sylius\ShowUi\Exception\ShowNotFoundException;

interface ShowRegistryInterface
{
    public function has(string $name): bool;

    /**
     * @return callable(ShowBuilder, object): void
     *
     * @throws ShowNotFoundException
     */
    public function get(string $name): callable;

    /**
     * @return list<string>
     */
    public function getNames(): array;

    /**
     * Finds the name of the show supporting the given resource (or class), walking up its parents and interfaces.
     *
     * @param object|class-string $resource
     */
    public function findNameFor(object|string $resource): ?string;
}
