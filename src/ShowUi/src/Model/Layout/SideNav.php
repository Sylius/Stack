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
use Sylius\ShowUi\Model\ElementInterface;

/**
 * Vertical tabs: a navigation switching between {@see Tab} panes, optionally separated by {@see SideNavDivider}s.
 */
class SideNav extends CompositeElement
{
    public function getType(): string
    {
        return 'side_nav';
    }

    /**
     * Enabled panes (every item but the dividers), sorted by priority.
     *
     * @return array<string, ElementInterface>
     */
    public function getPanes(): array
    {
        return array_filter($this->getChildren(), fn (ElementInterface $child): bool => !$this->isDivider($child));
    }

    public function isDivider(ElementInterface $child): bool
    {
        return $child instanceof SideNavDivider;
    }

    public function addItem(Tab|SideNavDivider $item): static
    {
        return $this->addChild($item);
    }

    public function withItems(Tab|SideNavDivider ...$items): static
    {
        foreach ($items as $item) {
            $this->addItem($item);
        }

        return $this;
    }
}
