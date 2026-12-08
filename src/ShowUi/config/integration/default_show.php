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

use Sylius\ShowUi\DefaultShow\DefaultShowProviderInterface;
use Sylius\ShowUi\DefaultShow\DoctrineDefaultShowProvider;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('sylius_show_ui.default_show_provider', DoctrineDefaultShowProvider::class)
        ->args([service('doctrine')->nullOnInvalid()])
    ;
    $services->alias(DefaultShowProviderInterface::class, 'sylius_show_ui.default_show_provider');
};
