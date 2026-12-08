# Sylius Stack Documentation

The Sylius stack is a set of tools for your Symfony projects. It comes with a bunch of components that work great independently, but when they come together, that's when the stack's magic truly operates! Indeed, the highlight of this project is the ability to configure an admin panel UI within minutes.

<div data-full-width="false"><figure><img src=".gitbook/assets/shadcn-admin-ui-dashboard.png" alt="Overview of an admin dashboard built with Shadcn Admin UI"><figcaption></figcaption></figure></div>

{% hint style="success" %}
**Try it in your browser:** the [online demo](https://sylius.github.io/Stack/) runs the demo application with Shadcn Admin UI, with PHP compiled to WebAssembly. Nothing to install: the test credentials are on the login page, and your changes stay in your browser.
{% endhint %}

## ⚙️ Installation

* [Getting started](getting-started.md)

## 📖 Cookbook

* [How to customize your admin panel](cookbook/admin_panel.md)
* [How to use in a DDD architecture](cookbook/ddd_architecture.md)

## 🎨 Admin panel themes

The admin panel templates are provided by [AdminUi](admin-ui/getting-started.md) and filled by a theme. Both themes share the same hooks, hookables and macro APIs, so the [cookbook](cookbook/admin_panel.md) applies to both of them.

| Theme                                                           | Built with                                          | When to use it                                         |
|-----------------------------------------------------------------|-----------------------------------------------------|--------------------------------------------------------|
| [**Shadcn Admin UI**](shadcn-admin-ui/getting-started.md)       | Tailwind CSS v4, shadcn/ui, AssetMapper, Symfony UX | Recommended for new projects                           |
| [**Bootstrap Admin UI**](bootstrap-admin-ui/getting-started.md) | Bootstrap 5, Tabler, prebuilt assets, Symfony UX    | Existing projects, or a look close to the Sylius admin |

Already on Bootstrap Admin UI? See [Migrating from Bootstrap Admin UI](shadcn-admin-ui/migration.md).

## 🧩 Components

* [**ResourceBundle:** Resource management system, routing and CRUD operations](resource/index.md)
* [**GridBundle:** Amazing grids with support of filters and custom fields integrated into Symfony](grid/index.md)
* [**ShowUi:** Configuration-driven show pages, rendered with your admin panel theme](show-ui/getting-started.md)
* [**ShadcnAdminUi:** Build your Tailwind CSS and shadcn/ui admin panels with Sylius and Symfony UX](shadcn-admin-ui/getting-started.md)
* [**BootstrapAdminUi:** Build your Bootstrap admin panels with Sylius and Symfony UX](bootstrap-admin-ui/getting-started.md)
* [**AdminUi:** Minimalist generic templates for your admin panels](admin-ui/getting-started.md)
* [**TwigExtra:** Additional Twig extensions for your Symfony projects](twig-extra/getting-started.md)
* [**TwigHooks:** Composable Twig layouts](twig-hooks/getting-started.md)
* [**UiTranslations:** Basic UI translations](ui-translations/getting-started.md)
