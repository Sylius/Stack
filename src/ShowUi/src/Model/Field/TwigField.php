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
 * Renders the value with a custom template (see setTemplate()). The template receives "value", "field", "resource" and "options",
 * empty values included: it renders its own empty state.
 */
class TwigField extends AbstractField
{
    public function getType(): string
    {
        return 'twig';
    }

    public function isEmpty(mixed $value): bool
    {
        return false;
    }
}
