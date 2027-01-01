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

use Sylius\AdminUi\Grid\CriterionFormatter;
use Sylius\AdminUi\Grid\GridPage;

return function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('sylius_admin_ui.grid.page', GridPage::class)
        ->args([
            service('request_stack'),
            service('router'),
        ])
    ;

    $services->set('sylius_admin_ui.grid.criterion_formatter', CriterionFormatter::class)
        ->args([
            service('translator'),
            service('doctrine')->nullOnInvalid(),
            service('property_accessor')->nullOnInvalid(),
        ])
    ;
};
