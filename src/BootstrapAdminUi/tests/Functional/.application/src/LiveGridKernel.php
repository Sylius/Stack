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

namespace TestApplication\Sylius\BootstrapAdminUi;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/** The test application, with the live grids enabled ("sylius_admin_ui.grid.live") */
final class LiveGridKernel extends Kernel
{
    /** @param array<string, mixed> $hooks Additional "sylius_twig_hooks.hooks" configuration */
    public function __construct(string $environment, bool $debug, private readonly array $hooks = [])
    {
        parent::__construct($environment, $debug);
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        parent::registerContainerConfiguration($loader);

        $loader->load(function (ContainerBuilder $container): void {
            $container->loadFromExtension('sylius_admin_ui', ['grid' => ['live' => true]]);
            $container->loadFromExtension('sylius_twig_hooks', ['hooks' => $this->hooks]);
        });
    }

    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '/live_grid_' . md5(serialize($this->hooks));
    }
}
