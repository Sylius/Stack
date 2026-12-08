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

namespace Sylius\AdminUi\Symfony\DependencyInjection;

use Sylius\Component\Grid\Definition\Grid;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

final class SyliusAdminUiExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new PhpFileLoader(
            $container,
            new FileLocator(dirname(__DIR__, 3) . '/config'),
        );

        $loader->load('services.php');

        $configuration = $this->getConfiguration([], $container);
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('sylius_admin_ui.routing', $config['routing']);

        if ($config['active_filters']['enabled'] && !class_exists(Grid::class)) {
            throw new \LogicException('The "sylius_admin_ui.active_filters" option requires sylius/grid-bundle: install it with "composer require sylius/grid-bundle".');
        }

        $container->getDefinition('sylius_admin_ui.twig.extension.active_filters')
            ->replaceArgument(3, $config['active_filters']['enabled'])
        ;
    }
}
