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

/**
 * Placeholder created by CompositeElement::add(): replaced at build time by a field guessed from the resource metadata.
 */
final class AutoField extends AbstractField
{
    public function getType(): string
    {
        return 'auto';
    }
}
