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
use Sylius\ShowUi\Model\Color;

class ProgressField extends AbstractField
{
    public function getType(): string
    {
        return 'progress';
    }

    public function setMax(int|float $max): static
    {
        return $this->setOption('max', $max);
    }

    public function getMax(): int|float
    {
        $max = $this->getOption('max', 100);

        return \is_int($max) || \is_float($max) ? $max : 100;
    }

    /**
     * Percentage of the max reached by the value, between 0 and 100, rounded to one decimal.
     */
    public function getPercent(mixed $value): float
    {
        $max = $this->getMax();

        if ($max <= 0 || !is_numeric($value)) {
            return 0.0;
        }

        return round(min(100, max(0, $value / $max * 100)), 1);
    }

    public function setColor(Color|string|null $color): static
    {
        return $this->setOption('color', $color);
    }

    public function getColor(): ?string
    {
        return $this->getColorOption('color');
    }
}
