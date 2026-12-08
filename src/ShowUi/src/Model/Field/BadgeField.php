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

class BadgeField extends AbstractField
{
    use ColorMappingTrait;

    public function getType(): string
    {
        return 'badge';
    }

    /**
     * Values displayed as badges: every item of an iterable, or the value itself.
     *
     * @return list<mixed>
     */
    public function getItems(mixed $value): array
    {
        if (\is_array($value)) {
            return array_values($value);
        }

        return $value instanceof \Traversable ? iterator_to_array($value, false) : [$value];
    }

    public function setOutline(bool $outline = true): static
    {
        return $this->setOption('outline', $outline);
    }

    public function isOutline(): bool
    {
        return true === $this->getOption('outline', false);
    }

    public function setPill(bool $pill = true): static
    {
        return $this->setOption('pill', $pill);
    }

    public function isPill(): bool
    {
        return true === $this->getOption('pill', false);
    }
}
