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

use Sylius\ShowUi\Model\Color;
use Sylius\ShowUi\Model\Value;

/**
 * Colors a value from a value => color map, falling back to a default color.
 *
 * @phpstan-require-extends \Sylius\ShowUi\Model\AbstractField
 */
trait ColorMappingTrait
{
    /**
     * @param array<int|string, Color|string> $colorMapping value (backed value, case name or scalar) => color
     */
    public function setColorMapping(array $colorMapping): static
    {
        return $this->setOption('color_mapping', $colorMapping);
    }

    /**
     * @return array<int|string, string>
     */
    public function getColorMapping(): array
    {
        return $this->getColorMapOption('color_mapping');
    }

    public function setDefaultColor(Color|string $color): static
    {
        return $this->setOption('default_color', $color);
    }

    public function getDefaultColor(): string
    {
        return $this->getColorOption('default_color') ?? Color::Secondary->value;
    }

    /**
     * Color of a value: its mapped color, or the default one.
     */
    public function getColorFor(mixed $value): string
    {
        return $this->getColorMapping()[Value::key($value)] ?? $this->getDefaultColor();
    }
}
