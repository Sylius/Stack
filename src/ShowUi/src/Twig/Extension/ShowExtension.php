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

namespace Sylius\ShowUi\Twig\Extension;

use Sylius\ShowUi\Twig\Runtime\ShowRuntime;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class ShowExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('sylius_show_ui', [ShowRuntime::class, 'renderShow'], ['is_safe' => ['html']]),
            new TwigFunction('sylius_show_ui_exists', [ShowRuntime::class, 'hasShow']),
            new TwigFunction('sylius_show_ui_render', [ShowRuntime::class, 'renderElement'], ['is_safe' => ['html']]),
            new TwigFunction('sylius_show_ui_value', [ShowRuntime::class, 'getValue']),
            new TwigFunction('sylius_show_ui_label', [ShowRuntime::class, 'getLabel']),
            new TwigFunction('sylius_show_ui_attributes', [ShowRuntime::class, 'renderAttributes'], ['is_safe' => ['html']]),
            new TwigFunction('sylius_show_ui_template', [ShowRuntime::class, 'getTemplate']),
            new TwigFunction('sylius_show_ui_association_href', [ShowRuntime::class, 'getAssociationHref']),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('sylius_show_ui_string', [ShowRuntime::class, 'stringify']),
        ];
    }
}
