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

use Sylius\ShowUi\Model\Value;

class FileField extends UrlField
{
    public function getType(): string
    {
        return 'file';
    }

    /**
     * Default link text: the last segment of the path.
     */
    public function getFileName(mixed $value): string
    {
        $path = Value::toString($value);
        $position = strrpos($path, '/');

        return false === $position ? $path : substr($path, $position + 1);
    }
}
