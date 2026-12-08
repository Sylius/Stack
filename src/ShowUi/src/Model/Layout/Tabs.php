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
 * Renders its {@see Tab} children as tabs inside a card.
 */
class Tabs extends CompositeElement
{
    public function getType(): string
    {
        return 'tabs';
    }

    public function addTab(Tab $tab): static
    {
        return $this->addChild($tab);
    }

    public function withTabs(Tab ...$tabs): static
    {
        foreach ($tabs as $tab) {
            $this->addTab($tab);
        }

        return $this;
    }
}
