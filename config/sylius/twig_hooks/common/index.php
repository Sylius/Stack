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

return static function (ContainerConfigurator $container): void {
    $container->extension('sylius_twig_hooks', [
        'hooks' => [
            'sylius_admin.common.index.content.header.title_block' => [
                'title' => [
                    'configuration' => [
                        'icon' => 'tabler:list-details',
                    ],
                ],
            ],

            // The grids of the index pages are live grids: filtering, sorting and pagination do not reload the page
            'sylius_admin.common.index.content.grid' => [
                'filters' => [
                    // The live grid renders its own filters
                    'enabled' => false,
                ],
                'data_table' => [
                    'template' => 'shared/crud/index/content/grid/live_data_table.html.twig',
                ],
                'no_data_block' => [
                    'template' => 'shared/crud/index/content/grid/no_results.html.twig',
                ],
            ],
        ],
    ]);
};
