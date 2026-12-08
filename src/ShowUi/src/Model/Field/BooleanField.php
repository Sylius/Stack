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

class BooleanField extends AbstractField
{
    public function getType(): string
    {
        return 'boolean';
    }

    /**
     * Only null is empty: false is rendered as "no".
     */
    public function isEmpty(mixed $value): bool
    {
        return null === $value;
    }

    public function setBadge(bool $badge): static
    {
        return $this->setOption('badge', $badge);
    }

    public function hasBadge(): bool
    {
        return false !== $this->getOption('badge', true);
    }
}
