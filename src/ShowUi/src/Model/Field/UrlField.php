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
use Sylius\ShowUi\Model\Value;

class UrlField extends AbstractField
{
    public function getType(): string
    {
        return 'url';
    }

    public function setNewTab(bool $newTab = true): static
    {
        return $this->setOption('new_tab', $newTab);
    }

    public function isNewTab(): bool
    {
        return true === $this->getOption('new_tab', false);
    }

    /**
     * Property path of the resource used as link text (defaults to the URL itself).
     */
    public function setLabelProperty(?string $labelProperty): static
    {
        return $this->setOption('label_property', $labelProperty);
    }

    public function getLabelProperty(): ?string
    {
        $property = $this->getOption('label_property');

        return \is_string($property) ? $property : null;
    }

    /**
     * The value as link target, null when it is not a safe URL (javascript:, data:, vbscript:).
     */
    public function getHref(mixed $value): ?string
    {
        $url = Value::toString($value);

        return Value::isSafeUrl($url) ? $url : null;
    }
}
