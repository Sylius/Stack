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
use Sylius\ShowUi\Model\Value;

class EnumField extends AbstractField
{
    public function getType(): string
    {
        return 'enum';
    }

    /**
     * Maps a value (backed value or case name) to a label.
     *
     * @param array<int|string, string> $choices
     */
    public function setChoices(array $choices): static
    {
        return $this->setOption('choices', $choices);
    }

    /**
     * @return array<int|string, string>
     */
    public function getChoices(): array
    {
        return $this->getStringMapOption('choices');
    }

    public function setTranslatable(bool $translatable = true): static
    {
        return $this->setOption('translatable', $translatable);
    }

    public function isTranslatable(): bool
    {
        return true === $this->getOption('translatable', false);
    }

    /**
     * Displays the value in a badge. Pass a value => color map to colorize each value.
     *
     * @param bool|array<int|string, Color|string> $badge
     */
    public function setBadge(bool|array $badge): static
    {
        return $this->setOption('badge', $badge);
    }

    public function hasBadge(): bool
    {
        $badge = $this->getOption('badge', false);

        return true === $badge || \is_array($badge);
    }

    /**
     * Color of the badge of a value: the one mapped by setBadge([...]), or "secondary".
     */
    public function getBadgeColor(mixed $value): string
    {
        return $this->getColorMapOption('badge')[Value::key($value)] ?? Color::Secondary->value;
    }

    /**
     * Label of a value: its choice, else the case name of an enum, else the value itself.
     */
    public function getChoiceLabel(mixed $value): string
    {
        return $this->getChoices()[Value::key($value)] ?? ($value instanceof \UnitEnum ? $value->name : Value::toString($value));
    }
}
