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
use Sylius\ShowUi\Model\Svg;
use Sylius\ShowUi\Model\Value;

/**
 * Renders a CSS icon class (e.g. "ti ti-star"). Inline SVG must be explicitly allowed; it is then sanitized.
 */
class IconField extends AbstractField
{
    public function getType(): string
    {
        return 'icon';
    }

    public function setSvgAllowed(bool $svgAllowed = true): static
    {
        return $this->setOption('allow_svg', $svgAllowed);
    }

    public function isSvgAllowed(): bool
    {
        return true === $this->getOption('allow_svg', false);
    }

    /**
     * Whether the value is inline SVG to render with getSvg(): only when explicitly allowed.
     */
    public function isSvg(mixed $value): bool
    {
        return $this->isSvgAllowed() && str_contains(Value::toString($value), '<svg');
    }

    /**
     * The inline SVG without scripts, event handlers, links, styles or external references, safe to output
     * unescaped. Empty when SVG is not allowed or the value is not a well-formed SVG document.
     */
    public function getSvg(mixed $value): string
    {
        return $this->isSvg($value) ? Svg::sanitize(trim(Value::toString($value))) ?? '' : '';
    }
}
