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

interface ShowRendererInterface
{
    /**
     * Renders an element (a whole show, a layout or a field) for the given resource.
     *
     * Supported options:
     *  - render_label (bool, default true): wraps fields with their label.
     *
     * @param array<string, mixed> $options
     */
    public function render(ElementInterface $element, mixed $resource, array $options = []): string;
}
