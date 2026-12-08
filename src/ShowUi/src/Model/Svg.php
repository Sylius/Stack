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

/**
 * Keeps the drawing part of an SVG document so it can be output unescaped: shapes, text, gradients, clip paths and
 * masks with their presentation attributes. Everything that can run code, load resources or style the page is removed
 * (scripts, event handlers, links, foreignObject, images, animations, style elements and attributes, classes, external
 * references). Ids, and the references to them, get a prefix derived from the SVG so they cannot target an element of
 * the page.
 *
 * @internal
 */
final class Svg
{
    private const SVG_NAMESPACE = 'http://www.w3.org/2000/svg';

    private const XLINK_NAMESPACE = 'http://www.w3.org/1999/xlink';

    private const ELEMENTS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc',
        'path', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'rect',
        'text', 'tspan',
        'linearGradient', 'radialGradient', 'stop', 'clipPath', 'mask',
    ];

    private const ATTRIBUTES = [
        'id', 'role', 'aria-hidden', 'aria-label', 'focusable', 'version',
        'viewBox', 'preserveAspectRatio', 'width', 'height', 'transform',
        'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy', 'dx', 'dy', 'd', 'points', 'pathLength',
        'fill', 'fill-rule', 'fill-opacity', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
        'stroke-dasharray', 'stroke-dashoffset', 'stroke-miterlimit', 'stroke-opacity', 'opacity', 'color',
        'display', 'visibility', 'vector-effect', 'shape-rendering', 'clip-path', 'clip-rule', 'mask',
        'clipPathUnits', 'maskUnits', 'maskContentUnits',
        'offset', 'stop-color', 'stop-opacity', 'gradientUnits', 'gradientTransform', 'spreadMethod',
        'font-family', 'font-size', 'font-weight', 'font-style', 'text-anchor', 'dominant-baseline', 'letter-spacing',
        'href',
    ];

    private function __construct()
    {
    }

    /**
     * The sanitized markup, or null when the value is not a well-formed document with an <svg> root.
     */
    public static function sanitize(string $svg): ?string
    {
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);

        try {
            // No LIBXML_NOENT: entities are never substituted, and documents declaring a DTD are rejected below.
            $loaded = '' !== trim($svg) && $document->loadXML($svg, \LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $root = $document->documentElement;

        if (!$loaded || null !== $document->doctype || null === $root || !self::isAllowedElement($root) || 'svg' !== $root->localName) {
            return null;
        }

        self::sanitizeElement($root, 'svg-' . substr(hash('xxh3', $svg), 0, 8) . '-');

        $markup = $document->saveXML($root);

        return false === $markup ? null : $markup;
    }

    private static function sanitizeElement(\DOMElement $element, string $idPrefix): void
    {
        foreach (iterator_to_array($element->attributes ?? []) as $attribute) {
            if (self::isAllowedAttribute($attribute)) {
                self::prefixIds($attribute, $idPrefix);
            } else {
                $element->removeAttributeNode($attribute);
            }
        }

        foreach (iterator_to_array($element->childNodes) as $child) {
            if ($child instanceof \DOMElement && self::isAllowedElement($child)) {
                self::sanitizeElement($child, $idPrefix);
            } elseif (!$child instanceof \DOMText || $child instanceof \DOMCdataSection) {
                // Disallowed elements are removed with their content, as well as comments, CDATA and processing
                // instructions.
                $element->removeChild($child);
            }
        }
    }

    private static function prefixIds(\DOMAttr $attribute, string $idPrefix): void
    {
        $attribute->value = match ($attribute->localName) {
            'id' => $idPrefix . $attribute->value,
            'href' => '#' . $idPrefix . substr($attribute->value, 1),
            default => (string) preg_replace('/url\s*\(\s*([\'"]?)\s*#([^\'")\s]*)\s*\1\s*\)/i', 'url(#' . $idPrefix . '$2)', $attribute->value),
        };
    }

    private static function isAllowedElement(\DOMElement $element): bool
    {
        return \in_array($element->namespaceURI, [null, self::SVG_NAMESPACE], true) &&
            \in_array($element->localName, self::ELEMENTS, true);
    }

    private static function isAllowedAttribute(\DOMAttr $attribute): bool
    {
        $name = $attribute->localName;
        $value = $attribute->value;

        if ('href' === $name) {
            // Only references to an element of the same document: <use href="#icon">
            return \in_array($attribute->namespaceURI, [null, self::XLINK_NAMESPACE], true) &&
                1 === preg_match('/^#[\w.:-]+$/', $value);
        }

        if (null !== $attribute->namespaceURI || !\in_array($name, self::ATTRIBUTES, true)) {
            return false;
        }

        // Paint servers, clip paths and masks may only reference an element of the same document: url(#gradient)
        return 1 !== preg_match('/url\s*+\(\s*+[\'"]?+\s*+(?!#)/i', $value);
    }
}
