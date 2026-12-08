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

namespace Sylius\ShowUi\Model\Field;

use Sylius\ShowUi\Model\AbstractField;

class StatusField extends AbstractField
{
    use ColorMappingTrait;

    public function getType(): string
    {
        return 'status';
    }

    public function setAnimated(bool $animated = true): static
    {
        return $this->setOption('animated', $animated);
    }

    public function isAnimated(): bool
    {
        return true === $this->getOption('animated', false);
    }
}
