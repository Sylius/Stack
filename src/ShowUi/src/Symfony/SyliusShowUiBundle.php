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

namespace Sylius\ShowUi\Symfony;

use Sylius\ShowUi\Symfony\DependencyInjection\Compiler\RegisterShowsPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class SyliusShowUiBundle extends Bundle
{
    /**
     * The package root (containing "config/" and "templates/") is the bundle path.
     */
    public function getPath(): string
    {
        return \dirname(__DIR__, 2);
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new RegisterShowsPass());
    }
}
