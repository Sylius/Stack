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

namespace Sylius\ShowUi\Renderer;

use Sylius\ShowUi\Model\ElementInterface;
use Sylius\ShowUi\Model\Value;

/**
 * Renders the HTML attributes of an element, merged with default ones (classes are concatenated).
 */
final class HtmlAttributes
{
    private function __construct()
    {
    }

    /**
     * @param array<string, mixed> $defaults
     */
    public static function render(ElementInterface $element, array $defaults = []): string
    {
        $attributes = array_merge($defaults, $element->getAttributes());

        $classes = trim(sprintf('%s %s', Value::toString($defaults['class'] ?? ''), Value::toString($element->getAttributes()['class'] ?? '')));
        unset($attributes['class']);

        if ('' !== $classes) {
            $attributes = ['class' => $classes] + $attributes;
        }

        $html = '';

        foreach ($attributes as $name => $value) {
            if (null === $value || false === $value) {
                continue;
            }

            $name = htmlspecialchars((string) $name, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');

            $html .= true === $value
                ? ' ' . $name
                : sprintf(' %s="%s"', $name, htmlspecialchars(Value::toString($value), \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8'));
        }

        return $html;
    }
}
