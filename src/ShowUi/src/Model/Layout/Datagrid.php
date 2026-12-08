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
 * Renders its fields on a responsive grid, each label above its value.
 */
class Datagrid extends CompositeElement
{
    public function getType(): string
    {
        return 'datagrid';
    }
}
