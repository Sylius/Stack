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

use Sylius\ShowUi\Exception\TemplateNotFoundException;
use Sylius\ShowUi\Model\ElementInterface;

final class TemplateResolver implements TemplateResolverInterface
{
    public const FIELD_ROW = 'field_row';

    /** Template of a field whose value is empty (see {@see \Sylius\ShowUi\Model\FieldInterface::isEmpty()}). */
    public const EMPTY = 'empty';

    /**
     * @param array<string, string> $templates element type => template
     */
    public function __construct(
        private readonly array $templates,
    ) {
    }

    public function resolve(ElementInterface $element): string
    {
        return $element->getTemplate()
            ?? $this->templates[$element->getType()]
            ?? throw TemplateNotFoundException::forElement($element);
    }

    public function getTemplate(string $type): string
    {
        return $this->templates[$type] ?? throw TemplateNotFoundException::forType($type);
    }

    public function getFieldRowTemplate(): string
    {
        return $this->getTemplate(self::FIELD_ROW);
    }
}
