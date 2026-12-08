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

use Sylius\ShowUi\Guesser\AutoFieldResolver;
use Sylius\ShowUi\Guesser\AutoFieldResolverInterface;
use Sylius\ShowUi\Guesser\ChainFieldGuesser;
use Sylius\ShowUi\Guesser\FieldGuesserInterface;
use Sylius\ShowUi\Guesser\NameFieldGuesser;
use Sylius\ShowUi\Guesser\PropertyInfoFieldGuesser;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('sylius_show_ui.field_guesser', ChainFieldGuesser::class)
        ->args([tagged_iterator('sylius_show_ui.field_guesser')])
    ;
    $services->alias(FieldGuesserInterface::class, 'sylius_show_ui.field_guesser');

    $services->set('sylius_show_ui.field_guesser.property_info', PropertyInfoFieldGuesser::class)
        ->args([service('property_info')->nullOnInvalid()])
        ->tag('sylius_show_ui.field_guesser', ['priority' => 100])
    ;

    $services->set('sylius_show_ui.field_guesser.name', NameFieldGuesser::class)
        ->tag('sylius_show_ui.field_guesser', ['priority' => 0])
    ;

    $services->set('sylius_show_ui.auto_field_resolver', AutoFieldResolver::class)
        ->args([
            service('sylius_show_ui.field_guesser'),
            service('property_info')->nullOnInvalid(),
        ])
    ;
    $services->alias(AutoFieldResolverInterface::class, 'sylius_show_ui.auto_field_resolver');
};
