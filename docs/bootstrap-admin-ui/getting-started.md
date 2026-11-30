---
description: >-
    Bootstrap Admin Ui lets you build your Bootstrap admin panels using Sylius and Symfony UX.
---

# Getting started

This package fills the [AdminUi package](../admin-ui/getting-started.md) templates with Bootstrap 5 and Tabler.

{% hint style="info" %}
Starting a new admin panel? [Shadcn Admin UI](../shadcn-admin-ui/getting-started.md) is the recommended theme. It keeps the same hooks, hookables and macro APIs: see [Migrating from Bootstrap Admin UI](../shadcn-admin-ui/migration.md).
{% endhint %}

## Installation

Install the package using Composer and Symfony Flex:

```bash
composer require sylius/bootstrap-admin-ui
```

<div data-full-width="false">

<figure><img src="../.gitbook/assets/recipes.png" alt="Flex recipes"></figure>

</div>

Type "a" or "p" to configure the packages via Symfony Flex: the recipe imports the theme configuration.

The package works out of the box with its prebuilt assets: no frontend build is needed. If your application starts its own Stimulus application (for instance with AssetMapper), read [Assets and AssetMapper](assets.md).

<div data-full-width="false">

<figure><img src="../.gitbook/assets/admin-dashboard.png" alt="Admin dashboard overview"></figure>

</div>

## Going further

| Page                                        | Content                                                    |
|---------------------------------------------|------------------------------------------------------------|
| [Assets and AssetMapper](assets.md)         | Prebuilt assets, your own Stimulus application             |
| [Branding](branding.md)                     | Sidebar and login page logos                               |
| [Menu](menu.md)                             | How the menu items are rendered, `always_open`             |
| [Copy to clipboard](components/copy-to-clipboard.md) | Copy buttons                                      |
| [Tooltips](components/tooltips.md)          | Bootstrap tooltips, inside Live Components too             |

The [cookbook](../cookbook/admin_panel.md) applies to both themes: replace the `@SyliusShadcnAdminUi` namespace of its examples with `@SyliusBootstrapAdminUi`.

## Configuring the CRUD templates

CRUD templates are split into configurable blocks.

You can add new blocks, disable existing ones, or reorder them using the [TwigHooks package](../twig-hooks/getting-started.md).

### Usage with the Sylius Resource package

{% code title="src/Entity/Speaker.php" lineNumbers="true" %}
```php
namespace App\Entity;

use Sylius\Resource\Metadata\AsResource;
use Sylius\Resource\Model\ResourceInterface;

#[AsResource(
    // We still use the Sylius admin ui templates dir.
    templatesDir: '@SyliusAdminUi/crud', 
)]
class Speaker implements ResourceInterface
{
    // ...
}

```
{% endcode %}

### Create

This package sets up the template content needed to create a new resource.

This adds configurable blocks to the `@SyliusAdminUi/crud/create.html.twig` template.

**Overview of the blocks**

```mermaid
flowchart LR
    Template(Create template) --> Hook{Hook 'create'}

    Hook --> Sidebar([Sidebar])
    Hook --> Navbar([Navbar])
    Hook --> Content([Content])
    
    Content --> HookContent{Hook 'content'}

    HookContent --> Flashes([Flashes])
    HookContent --> Header([Header])
    HookContent --> FormErrorAlert([Form Error Alert])
    HookContent --> Form([Form])
```

**Overview of the block templates**

```mermaid
flowchart LR
    Template["@SyliusAdminUi/crud/create.html.twig"] --> Hook["Hook: 'create'"]

    Hook --> Sidebar["@SyliusBootstrapAdminUi/shared/crud/common/sidebar.html.twig"]
    Hook --> Navbar["@SyliusBootstrapAdminUi/shared/crud/common/navbar.html.twig"]
    Hook --> Content["@SyliusBootstrapAdminUi/shared/crud/common/content.html.twig"]
```

### Index

This package sets up the template content needed to list resources.

This adds configurable blocks to the `@SyliusAdminUi/crud/index.html.twig` template.

**Overview of the blocks**

```mermaid
flowchart LR
    Template(Index template) --> Hook{Hook 'index'}

    Hook --> Sidebar([Sidebar])
    Hook --> Navbar([Navbar])
    Hook --> Content([Content])
    
    Content --> HookContent{Hook 'content'}

    HookContent --> Flashes([Flashes])
    HookContent --> Header([Header])
    HookContent --> Grid([Grid])
```

### Show

This package sets up the template content needed to show resource details.

This adds configurable blocks to the `@SyliusAdminUi/crud/show.html.twig` template.

**Overview of the blocks**

```mermaid
flowchart LR
    Template(Show template) --> Hook{Hook 'show'}

    Hook --> Sidebar([Sidebar])
    Hook --> Navbar([Navbar])
    Hook --> Content([Content])
    
    Content --> HookContent{Hook 'content'}

    HookContent --> Flashes([Flashes])
    HookContent --> Header([Header])
```
