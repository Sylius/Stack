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
 * Renders its children as a key/value table (label in a <th>, value in a <td>).
 */
class DetailsTable extends CompositeElement
{
    public function getType(): string
    {
        return 'details_table';
    }

    public function setLabelWidth(string $labelWidth): static
    {
        return $this->setOption('label_width', $labelWidth);
    }

    public function getLabelWidth(): string
    {
        $width = $this->getOption('label_width', '230px');

        return \is_string($width) ? $width : '230px';
    }
}
