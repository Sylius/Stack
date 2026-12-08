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

namespace Sylius\ShowUi\Model\Layout;

use Sylius\ShowUi\Model\CompositeElement;

/**
 * A row of a 12 columns grid: use it to lay out {@see Column}s or cards side by side.
 */
class Section extends CompositeElement
{
    use GridTrait;

    public function getType(): string
    {
        return 'section';
    }
}
