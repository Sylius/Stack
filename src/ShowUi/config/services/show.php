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

use Sylius\ShowUi\Accessor\ValueAccessor;
use Sylius\ShowUi\Accessor\ValueAccessorInterface;
use Sylius\ShowUi\Factory\ShowFactory;
use Sylius\ShowUi\Factory\ShowFactoryInterface;
use Sylius\ShowUi\Registry\ShowRegistry;
use Sylius\ShowUi\Registry\ShowRegistryInterface;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('sylius_show_ui.registry', ShowRegistry::class)
        ->args([
            '$shows' => service_locator([]),
            '$resourceClasses' => [],
        ])
    ;
    $services->alias(ShowRegistryInterface::class, 'sylius_show_ui.registry');

    $services->set('sylius_show_ui.value_accessor', ValueAccessor::class)
        ->args([service('property_accessor')->nullOnInvalid()])
    ;
    $services->alias(ValueAccessorInterface::class, 'sylius_show_ui.value_accessor');

    $services->set('sylius_show_ui.factory', ShowFactory::class)
        ->args([
            service('sylius_show_ui.registry'),
            service('sylius_show_ui.auto_field_resolver'),
            service('event_dispatcher')->nullOnInvalid(),
            // Only defined when "sylius_show_ui.default_show" is enabled.
            service('sylius_show_ui.default_show_provider')->nullOnInvalid(),
        ])
    ;
    $services->alias(ShowFactoryInterface::class, 'sylius_show_ui.factory');
};
