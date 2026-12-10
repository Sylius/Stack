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

/**
 * The test application with the environment indicator enabled, still in the "test" environment.
 */
final class EnvironmentIndicatorKernel extends Kernel
{
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        parent::registerContainerConfiguration($loader);

        $loader->load($this->getProjectDir() . '/config/environment_indicator/sylius_admin_ui.yaml');
    }

    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '/environment_indicator';
    }
}
