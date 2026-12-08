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

namespace Sylius\ShowUi\Builder;

use Sylius\ShowUi\Model\CompositeElement;

/**
 * Root element of a show, handed to every show definition.
 */
final class ShowBuilder extends CompositeElement
{
    public function getType(): string
    {
        return 'show';
    }
}
