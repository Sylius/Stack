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

use Sylius\ShowUi\Builder\ShowBuilder;
use Sylius\ShowUi\Exception\ShowNotFoundException;

interface ShowFactoryInterface
{
    /**
     * Builds the show of a resource, using the given show name or the show supporting the resource class.
     *
     * @throws ShowNotFoundException
     */
    public function create(object $resource, ?string $name = null): ShowBuilder;

    public function supports(object $resource, ?string $name = null): bool;
}
