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

namespace Sylius\ShowUi\Accessor;

interface ValueAccessorInterface
{
    /**
     * Reads a value from the resource. "." returns the resource itself; unreachable paths return null.
     */
    public function getValue(mixed $resource, string $path): mixed;
}
