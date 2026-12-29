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
use TestApplication\Sylius\BootstrapAdminUi\Model\Article;

final class CsrfProtectionDisabledKernel extends Kernel
{
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_csrf_protection_disabled';
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        parent::registerContainerConfiguration($loader);

        $loader->load(static function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', [
                'csrf_protection' => false,
                'form' => ['csrf_protection' => false],
                'workflows' => [
                    'article' => [
                        'type' => 'state_machine',
                        'marking_store' => ['type' => 'method', 'property' => 'state'],
                        'supports' => [Article::class],
                        'places' => ['draft', 'published'],
                        'transitions' => [
                            'publish' => ['from' => 'draft', 'to' => 'published'],
                        ],
                    ],
                ],
            ]);
        });
    }
}
