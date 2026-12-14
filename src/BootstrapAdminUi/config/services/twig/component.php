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

use Sylius\AdminUi\Twig\Component\GridComponent;
use Sylius\BootstrapAdminUi\Twig\Component\UserDropdownComponent;
use Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

return function (ContainerConfigurator $configurator, ContainerBuilder $builder): void {
    $services = $configurator->services();

    $services->set('sylius_bootstrap_admin_ui.twig.component.navbar.user_dropdown', UserDropdownComponent::class)
        ->public()
        ->args([
            param('sylius_admin_ui.routing'),
            service('security.token_storage'),
            service('router'),
        ])
        ->tag('twig.component', [
            'key' => 'sylius_bootstrap_admin_ui:navbar:user_dropdown',
            'template' => '@SyliusBootstrapAdminUi/shared/components/navbar/user.html.twig',
        ]);

    // Experimental: rendered on the index pages when "sylius_admin_ui.grid.live" is enabled
    /** @var array<string, class-string> $bundles */
    $bundles = $builder->getParameter('kernel.bundles');
    if (isset($bundles['LiveComponentBundle'], $bundles['SyliusGridBundle']) && trait_exists(ComponentWithGridTrait::class)) {
        $services->set('sylius_bootstrap_admin_ui.twig.component.grid', GridComponent::class)
            ->public()
            ->args([
                service('sylius_resource.grid.contextual_view_factory'),
                service('sylius_resource.registry'),
            ])
            // The grid view is built by the contextual grid view factory (see GridComponent::createGridView())
            ->call('setGridProvider', [service('sylius_grid.provider')])
            ->call('setParametersSanitizer', [service('sylius_grid.parameters_sanitizer')])
            ->call('setMaxPerPageResolver', [service('sylius_grid.max_per_page_resolver')])
            ->call('setRequestStack', [service('request_stack')])
            ->call('setFiltersFormFactory', [service('form.factory')])
            ->call('setFilterFormTypeRegistry', [service('sylius_grid.form_registry.filter')])
            ->call('setLiveResponder', [service('ux.live_component.live_responder')])
            ->tag('twig.component', (new AsLiveComponent(
                name: 'sylius_admin_ui:grid',
                template: '@SyliusBootstrapAdminUi/shared/components/grid/data_table.html.twig',
                route: GridComponent::ROUTE,
            ))->serviceConfig())
        ;
    }
};
