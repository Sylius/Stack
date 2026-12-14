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

use Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait;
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

        $isLiveGridEnabled = $config['grid']['live']['enabled'];
        if ($isLiveGridEnabled && !$this->canRenderLiveGrids($container)) {
            throw new \LogicException('The live grids ("sylius_admin_ui.grid.live") require the SyliusGridBundle (sylius/grid-bundle 1.17 or higher) and the LiveComponentBundle (symfony/ux-live-component) to be enabled.');
        }

        $container->setParameter('sylius_admin_ui.grid.live.enabled', $isLiveGridEnabled);
    }

    private function canRenderLiveGrids(ContainerBuilder $container): bool
    {
        /** @var array<string, class-string> $bundles */
        $bundles = $container->hasParameter('kernel.bundles') ? $container->getParameter('kernel.bundles') : [];

        return isset($bundles['LiveComponentBundle'], $bundles['SyliusGridBundle']) && trait_exists(ComponentWithGridTrait::class);
    }
}
