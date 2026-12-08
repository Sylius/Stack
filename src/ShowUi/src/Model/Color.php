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

namespace Sylius\ShowUi\Model;

use Sylius\ShowUi\Exception\InvalidShowException;

/**
 * Semantic colors of badges, statuses and progress bars: each theme maps them to its own classes.
 */
enum Color: string
{
    case Primary = 'primary';
    case Secondary = 'secondary';
    case Success = 'success';
    case Info = 'info';
    case Warning = 'warning';
    case Danger = 'danger';

    /**
     * @throws InvalidShowException
     */
    public static function normalize(self|string $color): string
    {
        if ($color instanceof self) {
            return $color->value;
        }

        return (self::tryFrom($color) ?? throw new InvalidShowException(sprintf('Invalid color "%s", expected one of "%s".', $color, implode('", "', array_column(self::cases(), 'value')))))->value;
    }
}
