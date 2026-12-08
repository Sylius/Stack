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

use Sylius\ShowUi\Model\CompositeElementInterface;

/**
 * Lays its children out on a 12 columns grid: a child that is not a {@see Column} takes the full width.
 *
 * @phpstan-require-implements CompositeElementInterface
 */
trait GridTrait
{
    /**
     * Enabled children sorted by priority, each one being a column: the other children are wrapped in a full-width one.
     *
     * @return array<string, Column>
     */
    public function getColumns(): array
    {
        $columns = [];

        foreach ($this->getChildren() as $name => $child) {
            $columns[$name] = $child instanceof Column ? $child : Column::create($name)->addChild($child);
        }

        return $columns;
    }
}
