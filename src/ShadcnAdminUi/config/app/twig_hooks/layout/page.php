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

// Hooks rendered by the "@SyliusAdminUi/layout.html.twig" layout, used by custom admin pages.
return static function (ContainerConfigurator $container): void {
    $container->extension('sylius_twig_hooks', [
        'hooks' => [
            'sylius_admin.layout' => [
                'sidebar' => [
                    'template' => '@SyliusShadcnAdminUi/shared/crud/common/sidebar.html.twig',
                    'condition' => "@=not ('sidebar' in (_context.hidden_zones ?? []))",
                ],
                'navbar' => [
                    'template' => '@SyliusShadcnAdminUi/shared/crud/common/navbar.html.twig',
                    'condition' => "@=not ('navbar' in (_context.hidden_zones ?? []))",
                ],
                'content' => [
                    'template' => '@SyliusShadcnAdminUi/shared/crud/common/content.html.twig',
                ],
            ],

            'sylius_admin.layout.content' => [
                'flashes' => [
                    'template' => '@SyliusShadcnAdminUi/shared/crud/common/content/flashes.html.twig',
                ],
                'header' => [
                    'template' => '@SyliusShadcnAdminUi/shared/crud/common/content/header.html.twig',
                ],
                'main' => [
                    'template' => '@SyliusShadcnAdminUi/shared/layout/content/main.html.twig',
                ],
                'footer' => [
                    'template' => '@SyliusShadcnAdminUi/shared/crud/common/content/footer.html.twig',
                    'condition' => "@=not ('footer' in (_context.hidden_zones ?? []))",
                    'priority' => -100,
                ],
            ],

            'sylius_admin.layout.content.header' => [
                'breadcrumbs' => [
                    'template' => '@SyliusShadcnAdminUi/shared/layout/content/header/breadcrumbs.html.twig',
                ],
                'title_block' => [
                    'template' => '@SyliusShadcnAdminUi/shared/crud/common/content/header/title_block.html.twig',
                ],
            ],

            'sylius_admin.layout.content.header.title_block' => [
                'title' => [
                    'template' => '@SyliusShadcnAdminUi/shared/layout/content/header/title_block/title.html.twig',
                ],
                'actions' => [
                    'template' => '@SyliusShadcnAdminUi/shared/layout/content/header/title_block/actions.html.twig',
                ],
            ],
        ],
    ]);
};
