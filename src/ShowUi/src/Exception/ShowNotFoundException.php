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

namespace Sylius\ShowUi\Exception;

final class ShowNotFoundException extends \RuntimeException implements ExceptionInterface
{
    public static function forName(string $name): self
    {
        return new self(sprintf('Show "%s" does not exist. Did you register it with the #[AsShow] attribute?', $name));
    }

    public static function forResource(object $resource): self
    {
        return new self(sprintf('No show supports resources of class "%s". Did you register one with #[AsShow(resourceClass: ...)]?', $resource::class));
    }
}
