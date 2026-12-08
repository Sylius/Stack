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

interface TemplateResolverInterface
{
    /**
     * @throws TemplateNotFoundException
     */
    public function resolve(ElementInterface $element): string;

    /**
     * Template configured for a type ("card", "string", "field_row", "twig_hooks"...).
     *
     * @throws TemplateNotFoundException
     */
    public function getTemplate(string $type): string;

    /**
     * Template wrapping a field with its label.
     */
    public function getFieldRowTemplate(): string;
}
