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

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Sylius\ShowUi\Renderer\LabelGenerator;
use Sylius\ShowUi\Renderer\ShowRendererInterface;
use Sylius\ShowUi\Renderer\TemplateResolver;
use Sylius\ShowUi\Renderer\TemplateResolverInterface;
use Sylius\ShowUi\Renderer\TwigShowRenderer;
use Sylius\ShowUi\Twig\Extension\ShowExtension;
use Sylius\ShowUi\Twig\Runtime\ShowRuntime;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('sylius_show_ui.template_resolver', TemplateResolver::class)
        ->args([param('sylius_show_ui.templates')])
    ;
    $services->alias(TemplateResolverInterface::class, 'sylius_show_ui.template_resolver');

    $services->set('sylius_show_ui.label_generator', LabelGenerator::class)
        ->args([
            param('sylius_show_ui.label_prefix'),
            service('translator')->nullOnInvalid(),
        ])
    ;

    $services->set('sylius_show_ui.renderer', TwigShowRenderer::class)
        ->args([
            service('twig'),
            service('sylius_show_ui.template_resolver'),
            service('sylius_show_ui.value_accessor'),
        ])
    ;
    $services->alias(ShowRendererInterface::class, 'sylius_show_ui.renderer');

    $services->set('sylius_show_ui.twig.extension', ShowExtension::class)
        ->tag('twig.extension')
    ;

    $services->set('sylius_show_ui.twig.runtime', ShowRuntime::class)
        ->args([
            service('sylius_show_ui.factory'),
            service('sylius_show_ui.renderer'),
            service('sylius_show_ui.value_accessor'),
            service('sylius_show_ui.label_generator'),
            service('sylius_show_ui.template_resolver'),
            service('router')->nullOnInvalid(),
        ])
        ->tag('twig.runtime')
    ;
};
