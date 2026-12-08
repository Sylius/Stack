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

namespace Sylius\ShowUi\Model;

interface FieldInterface extends ElementInterface
{
    /**
     * Property path used to read the value from the resource. "." means the resource itself.
     */
    public function getPath(): string;

    public function setPath(string $path): static;

    /**
     * Whether the value is rendered by the "empty" template instead of the field template.
     */
    public function isEmpty(mixed $value): bool;

    /**
     * Value displayed when the value is empty (translated).
     */
    public function getEmptyValue(): string;

    public function setEmptyValue(string $emptyValue): static;
}
