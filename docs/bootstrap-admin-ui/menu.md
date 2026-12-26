---
description: >-
    How Bootstrap Admin UI renders the items of the admin menu.
---

# Menu

Items are added by decorating the menu builder, as explained in [Customizing the menu](../cookbook/admin_panel/menu.md). This page lists what Bootstrap Admin UI does with them.

<div data-full-width="false">

<figure><img src="../.gitbook/assets/sidebar_menu.png" alt="Sidebar menu"></figure>

</div>

## Item types

| Item                       | Rendering                                                               |
|----------------------------|-------------------------------------------------------------------------|
| Top-level item             | A link of the sidebar, with its icon                                    |
| Top-level item with children | A dropdown, opened when one of its children is the current page       |
| Child item                 | A link of the dropdown                                                  |

Only two levels are rendered.

<div data-full-width="false">

<figure><img src="../.gitbook/assets/submenu_items.png" alt="Submenu items"></figure>

</div>

## Options

| Option                                    | Level | Effect                                                    |
|-------------------------------------------|-------|-----------------------------------------------------------|
| `setLabelAttribute('icon', 'tabler:…')`   | 1     | Icon in front of the label (any Symfony UX Icons name); without icon, the first letter of the label is shown when the sidebar is collapsed |
| `linkAttributes: {target: '_blank'}`      | 1, 2  | Opens the link in a new tab, with an external link icon   |
| `extras: {always_open: true}`             | 1     | Dropdown expanded on page load                            |
| `attributes: {class: '…'}`                | 1, 2  | Classes added to the `<li>`                               |

{% hint style="success" %}
**🧠 Expand a menu by default**

Set the `always_open` extra on the parent item, not on one of its children:

```php
$library = $menu
    ->addChild('library')
    ->setLabel('app.ui.library')
    ->setLabelAttribute('icon', 'tabler:books')
    ->setExtra('always_open', true)
;
```
{% endhint %}

## Sidebar menu hook

The search field and the items are rendered by the `sylius_admin.common.component.sidebar.menu` hook:

| Hookable | Priority | Content          |
|----------|----------|------------------|
| `search` | 100      | The search field |
| `items`  | 0        | The menu items   |

A hookable with a priority between 100 and 0 is rendered between the search field and the items. The example below disables the search field, replaces the items template and adds a template above the items:

{% tabs %}
{% tab title="YAML" %}
{% code title="config/packages/sylius_twig_hooks.yaml" lineNumbers="true" %}
```yaml
sylius_twig_hooks:
    hooks:
        'sylius_admin.common.component.sidebar.menu':
            search:
                enabled: false
            items:
                template: 'shared/crud/common/sidebar/menu/items.html.twig'
            notice:
                template: 'shared/crud/common/sidebar/menu/notice.html.twig'
                priority: 50
```
{% endcode %}
{% endtab %}

{% tab title="PHP" %}
{% code title="config/packages/sylius_twig_hooks.php" lineNumbers="true" %}
```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('sylius_twig_hooks', [
        'hooks' => [
            'sylius_admin.common.component.sidebar.menu' => [
                'search' => [
                    'enabled' => false,
                ],
                'items' => [
                    'template' => 'shared/crud/common/sidebar/menu/items.html.twig',
                ],
                'notice' => [
                    'template' => 'shared/crud/common/sidebar/menu/notice.html.twig',
                    'priority' => 50,
                ],
            ],
        ],
    ]);
};
```
{% endcode %}
{% endtab %}
{% endtabs %}

{% hint style="info" %}
Shadcn Admin UI supports more item types (sections, headers, external links) and a menu search: see its [Menu](../shadcn-admin-ui/menu.md) page.
{% endhint %}
