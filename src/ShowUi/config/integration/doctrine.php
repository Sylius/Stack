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

use Sylius\ShowUi\Guesser\DoctrineFieldGuesser;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('sylius_show_ui.field_guesser.doctrine', DoctrineFieldGuesser::class)
        ->args([service('doctrine')->nullOnInvalid()])
        ->tag('sylius_show_ui.field_guesser', ['priority' => 200])
    ;
};
