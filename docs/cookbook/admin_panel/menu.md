# Customizing the menu

## Decorate the menu builder

The sidebar menu is built by the `sylius_admin_ui.knp.menu_builder` service, a [KnpMenu](https://github.com/KnpLabs/KnpMenu) builder shared by both themes. To add your items, decorate it:

{% code title="src/Menu/MenuBuilder.php" lineNumbers="true" %}
```php
declare(strict_types=1);

namespace App\Menu;

use Knp\Menu\ItemInterface;
use Sylius\AdminUi\Knp\Menu\MenuBuilderInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

#[AsDecorator(decorates: 'sylius_admin_ui.knp.menu_builder')]
final readonly class MenuBuilder implements MenuBuilderInterface
{
    public function __construct(
        private MenuBuilderInterface $menuBuilder,
    ) {
    }

    public function createMenu(array $options): ItemInterface
    {
        $menu = $this->menuBuilder->createMenu($options);

        $menu
            ->addChild('dashboard', [
                'route' => 'sylius_admin_ui_dashboard',
            ])
            ->setLabel('sylius.ui.dashboard')
            ->setLabelAttribute('icon', 'lucide:layout-dashboard')
        ;

        return $menu;
    }
}
```
{% endcode %}

Labels are translation keys. Icons are [Symfony UX Icons](https://symfony.com/bundles/ux-icons/current/index.html) names: any icon set works, the themes use `lucide:*` (Shadcn Admin UI) and `tabler:*` (Bootstrap Admin UI).

## Add submenu items

A top-level item with children becomes a collapsible group:

```php
// ...
#[AsDecorator(decorates: 'sylius_admin_ui.knp.menu_builder')]
final readonly class MenuBuilder implements MenuBuilderInterface
{
    // ...

    public function createMenu(array $options): ItemInterface
    {
        $menu = $this->menuBuilder->createMenu($options);
        // ...
        $this->addLibrarySubMenu($menu);

        return $menu;
    }

    private function addLibrarySubMenu(ItemInterface $menu): void
    {
        $library = $menu
            ->addChild('library')
            ->setLabel('app.ui.library')
            ->setLabelAttribute('icon', 'lucide:library')
        ;

        $library->addChild('books', ['route' => 'app_admin_book_index'])
            ->setLabel('app.ui.books')
        ;
    }
}
```

It opens by itself when one of its children is the current page. Set the `always_open` extra on the parent item to expand it on every page:

```php
$library = $menu
    ->addChild('library')
    ->setLabel('app.ui.library')
    ->setLabelAttribute('icon', 'lucide:library')
    ->setExtra('always_open', true)
;
```

## Add a badge

The `badge` extra shows a count or a short text at the end of an item, in both themes. It is hidden when empty or `0`:

```php
$library->addChild('books', ['route' => 'app_admin_book_index'])
    ->setLabel('app.ui.books')
    ->setExtra('badge', 3)
    ->setExtra('badge_color', 'orange') // "primary" by default
;
```

## Theme specifics

Each theme renders the items its own way:

* [Shadcn Admin UI](../../shadcn-admin-ui/menu.md): sections, headers, external links, menu search, sidebar collapsed to icons;
* [Bootstrap Admin UI](../../bootstrap-admin-ui/menu.md): dropdowns and external links.

{% hint style="info" %}
Lock the icons you use before deploying, otherwise they are fetched from the Iconify API at runtime:

```bash
php bin/console ux:icons:lock
```
{% endhint %}
