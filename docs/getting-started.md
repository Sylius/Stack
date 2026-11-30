# Getting started

## Setup an admin panel

The Sylius Stack comes with a bunch of components that work great independently, but when they come together, that's when the stack's magic truly operates!
Indeed, the highlight of this project is the ability to configure an admin panel UI within minutes.

This guide installs the admin panel with [Shadcn Admin UI](shadcn-admin-ui/getting-started.md), the recommended theme (Tailwind CSS v4 and shadcn/ui). Prefer Bootstrap? Jump to [Using Bootstrap Admin UI instead](#using-bootstrap-admin-ui-instead).

### Create a new project

You can set up the Sylius Stack on existing Symfony projects, but in the case you are starting from scratch, here is what you need to do.

```bash
# With Composer:
composer create-project symfony/skeleton:"8.0.*" my_project_directory
cd my_project_directory
composer require webapp

# Or with Symfony CLI:
symfony new my_project_directory --version="8.0.*" --webapp
cd my_project_directory
```

### Allow Contrib Recipes

Sylius Stack recipes are hosted in the `symfony/recipes-contrib` repository. To ensure Symfony Flex installs them automatically, enable contrib recipes before requiring the packages:

```bash
composer config extra.symfony.allow-contrib true
```

### Install the packages

```bash
composer require -W \
  doctrine/orm \
  doctrine/doctrine-bundle \
  pagerfanta/doctrine-orm-adapter \
  symfony/asset-mapper \
  sylius/shadcn-admin-ui \
  sylius/ui-translations
```

Type "a" or "p" to configure the packages via Symfony Flex.

Import the theme configuration (hooks, grid templates, component prefixes):

{% code title="config/packages/sylius_shadcn_admin_ui.yaml" lineNumbers="true" %}
```yaml
imports:
    - { resource: '@SyliusShadcnAdminUiBundle/config/app.php' }
```
{% endcode %}

### Add the stylesheet and the JavaScript entrypoint

Create the Tailwind entry of the admin panel:

{% code title="assets/styles/admin.css" lineNumbers="true" %}
```css
@import "tailwindcss";
@import "../../vendor/sylius/shadcn-admin-ui/assets/styles/theme.css";
```
{% endcode %}

{% code title="config/packages/symfonycasts_tailwind.yaml" lineNumbers="true" %}
```yaml
symfonycasts_tailwind:
    binary_version: 'v4.3.3'
    input_css:
        - '%kernel.project_dir%/assets/styles/admin.css'
```
{% endcode %}

Then the `admin` importmap entrypoint, which starts Stimulus:

{% code title="assets/admin.js" lineNumbers="true" %}
```js
import './stimulus_bootstrap.js';
```
{% endcode %}

{% code title="importmap.php" lineNumbers="true" %}
```php
'admin' => ['path' => './assets/admin.js', 'entrypoint' => true],
```
{% endcode %}

Do not forget to set your application secret environment variable:

{% code title=".env" %}
```dotenv
# ...
APP_SECRET=UseYourOwnSecretPlease
```
{% endcode %}

### Run your web server

```bash
php bin/console tailwind:build assets/styles/admin.css --watch
```

```bash
docker compose up -d
symfony serve -d
```

The admin panel is ready to use.
Now, it's your turn!

<div data-full-width="false">

<figure><img src=".gitbook/assets/shadcn-admin-ui-dashboard.png" alt="Admin dashboard overview"></figure>

</div>

{% hint style="info" %}
The [Shadcn Admin UI getting started](shadcn-admin-ui/getting-started.md) covers the details: requirements, Symfony UX Autocomplete, icons in production and a checklist.
{% endhint %}

### Next steps

* [Create your first CRUD pages](cookbook/admin_panel/basic_operations.md)
* [Secure the admin panel](cookbook/admin_panel/security.md)
* [Add your pages to the menu](cookbook/admin_panel/menu.md)
* [Pick a color theme](shadcn-admin-ui/theming.md)

## Using Bootstrap Admin UI instead

[Bootstrap Admin UI](bootstrap-admin-ui/getting-started.md) ships prebuilt assets: no Tailwind build is needed. Replace `sylius/shadcn-admin-ui` with `sylius/bootstrap-admin-ui` in the `composer require` command above and skip the stylesheet and JavaScript steps: its Flex recipe configures everything.

```bash
composer require -W \
  doctrine/orm \
  doctrine/doctrine-bundle \
  pagerfanta/doctrine-orm-adapter \
  symfony/asset-mapper \
  sylius/bootstrap-admin-ui \
  sylius/ui-translations
```

<div data-full-width="false">

<figure><img src=".gitbook/assets/recipes.png" alt="Flex recipes"></figure>

</div>

{% hint style="warning" %}
Install only one theme: never enable `SyliusShadcnAdminUiBundle` and `SyliusBootstrapAdminUiBundle` in the same kernel.
{% endhint %}

If your application starts its own Stimulus application with AssetMapper, read [Assets and AssetMapper](bootstrap-admin-ui/assets.md).
