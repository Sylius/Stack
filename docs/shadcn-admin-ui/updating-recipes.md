---
description: >-
    For contributors of the Sylius Stack: how to update the shadcn recipes bundled in Shadcn Admin UI.
---

# Updating the shadcn recipes

{% hint style="info" %}
This page is for contributors of the Sylius Stack. To use the components in your application, see [Components](components.md).
{% endhint %}

The components of `templates/components/shadcn/` and the controllers of `assets/controllers/shadcn/` are recipes of
the [shadcn kit of Symfony UX Toolkit](https://ux.symfony.com/toolkit/kits/shadcn), renamed for the bundle.
`app:shadcn:update`, a command of the test application, installs them again from `symfony/ux-toolkit` and applies the renaming.

{% hint style="warning" %}
`symfony/ux-toolkit` is a development dependency of the package, enabled in the test application. Its 3.x versions
require PHP 8.4: on an older PHP version, Composer installs v2.36.1, whose kit is outdated. Run this procedure on
PHP 8.4+.
{% endhint %}

| Recipe                                   | Bundle                                            |
|------------------------------------------|---------------------------------------------------|
| `templates/components/Button.html.twig`  | `templates/components/shadcn/Button.html.twig`    |
| `assets/controllers/dialog_controller.js`| `assets/controllers/shadcn/dialog_controller.js`  |
| `<twig:Button>`, `component('Button')`   | `<twig:shadcn:Button>`, `component('shadcn:Button')` |
| `data-controller="dialog"`, `click->dialog#open`, `data-dialog-target`, `data-dialog-open-value` | `shadcn--dialog` everywhere |

## 1. Update the kit

```bash
composer update symfony/ux-toolkit
```

## 2. Install the recipes

```bash
APP_ENV=dev php tests/Functional/.application/bin/console app:shadcn:update               # every bundled recipe
APP_ENV=dev php tests/Functional/.application/bin/console app:shadcn:update button dialog # some of them
```

{% hint style="info" %}
Without argument, the bundled recipes are deduced from the components of `templates/components/shadcn/`
(`AlertDialog.html.twig` → `alert-dialog`). Recipe dependencies (e.g. `button` for `dialog`) are installed too.
To add a new recipe, pass its name.
{% endhint %}

## 3. Review the diff

The files are **overwritten**: `git diff` shows both the changes of the kit and the local changes of the bundle that
were lost. Keep the former, restore the latter (`git checkout -p`).

Local changes to restore after an update (as of UX Toolkit 3.7):

| File                                                       | Local change                                                                 |
|------------------------------------------------------------|------------------------------------------------------------------------------|
| `DropdownMenu/{Item,CheckboxItem,RadioItem,SubTrigger}`    | `cursor-pointer` instead of `cursor-default`                                 |
| `dropdown_menu_controller.js`                              | A pointer click focuses the menu, not its first item (no highlighted item)   |

Update this table when you add or drop a local change.

{% hint style="warning" %}
Classes copied outside the components must be synced **by hand**:

- `shared/helper/ui.html.twig`: `Button`
- `shared/form_theme.html.twig`: `Field`, `Input`, `Checkbox`, `Switch`, `NativeSelect`, `Alert`
- `shared/crud/common/sidebar/menu/menu.html.twig`: `Sidebar`, `Collapsible`
- `shared/pagerfanta.html.twig`: `Pagination`, `Button`
- `shared/components/badge.html.twig`: `Badge`
- `shared/components/confirmation_modal.html.twig`: `AlertDialog`, `Dialog/Footer`
- `shared/crud/index/content/grid/filters.html.twig`: `Card`, `Collapsible`
- `shared/crud/index/content/grid/no_results.html.twig`: `Empty`
- `shared/crud/index/content/grid/no_results/image.html.twig`: `Empty/Media`
- `shared/helper/_checkbox.html.twig`: `Checkbox`
- `shared/helper/header.html.twig`: `Empty/Media`
- `shared/helper/sorting.html.twig`: `Table/Head`
- `shared/helper/table.html.twig`: `Table`
{% endhint %}

## 4. Check

Browse the test application (sidebar, menus, dialogs, forms), then run the tests:

```bash
vendor/bin/phpunit
```
