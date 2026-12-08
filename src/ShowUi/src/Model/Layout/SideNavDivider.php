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

use Sylius\ShowUi\Model\AbstractElement;

/**
 * A labelled separator between the {@see Tab}s of a {@see SideNav}.
 */
class SideNavDivider extends AbstractElement
{
    public function getType(): string
    {
        return 'side_nav_divider';
    }
}
