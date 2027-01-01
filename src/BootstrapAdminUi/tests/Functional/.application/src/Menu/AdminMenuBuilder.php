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

namespace TestApplication\Sylius\BootstrapAdminUi\Menu;

use Knp\Menu\ItemInterface;
use Sylius\AdminUi\Knp\Menu\MenuBuilderInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

#[AsDecorator(decorates: 'sylius_admin_ui.knp.menu_builder')]
final class AdminMenuBuilder implements MenuBuilderInterface
{
    public function __construct(private MenuBuilderInterface $menuBuilder)
    {
    }

    public function createMenu(array $options): ItemInterface
    {
        $menu = $this->menuBuilder->createMenu($options);

        $menu
            ->addChild('dashboard', [
                'route' => 'sylius_admin_ui_dashboard',
            ])
            ->setLabel('app.ui.dashboard')
            ->setLabelAttribute('icon', 'tabler:dashboard')
            ->setExtra('badge', 0)
        ;

        $this->addLibrarySubMenu($menu);

        return $menu;
    }

    private function addLibrarySubMenu(ItemInterface $menu): void
    {
        $library = $menu
            ->addChild('library')
            ->setLabel('app.menu.library')
            ->setLabelAttribute('icon', 'tabler:books')
            ->setExtra('translation_domain', 'menu')
            ->setExtra('badge', 'New')
        ;

        $library->addChild('books', ['route' => 'app_book_index'])
            ->setLabel('app.ui.books')
            ->setLabelAttribute('icon', 'book')
            ->setExtra('badge', 3)
            ->setExtra('badge_color', 'orange')
        ;
    }
}
