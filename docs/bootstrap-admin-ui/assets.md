---
description: >-
    How the Bootstrap Admin UI package loads its stylesheets, scripts and Stimulus controllers, and how to use it with your own AssetMapper Stimulus application.
---

# Assets and AssetMapper

## Prebuilt assets (default)

The package ships prebuilt assets in its `public/` directory, installed by `assets:install` under `public/bundles/syliusbootstrapadminui/`.
They are loaded through the following hookables of the admin base layout:

| Hook                            | Hookable     | Content                                                                               |
|---------------------------------|--------------|---------------------------------------------------------------------------------------|
| `sylius_admin.base#stylesheets` | `styles`     | Tabler/Bootstrap styles of the admin panel                                            |
| `sylius_admin.base#stylesheets` | `symfony_ux` | Stylesheets of the Symfony UX packages (Tom Select, Live Components)                  |
| `sylius_admin.base#javascripts` | `javascripts`| Scripts of the admin panel                                                            |
| `sylius_admin.base#javascripts` | `symfony_ux` | A Stimulus application with the Symfony UX controllers and the package's controllers |

Nothing else is needed: this works whether your application uses Webpack Encore, AssetMapper or no frontend tooling at all.

## Using your own Stimulus application (AssetMapper)

The prebuilt assets start their own Stimulus application (the `symfony_ux` hookables).
If your application uses [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html) and starts its own Stimulus application, replace these prebuilt assets with your importmap to avoid running two Stimulus applications (and duplicate Ajax calls), and take control of Stimulus initialization in your own code.

### Preparing Stimulus for AssetMapper

StimulusBundle needs an `assets/controllers.json` file and an `assets/controllers/` directory.
When the StimulusBundle recipe was applied on a Webpack Encore project, the `assets/controllers/` directory may not exist. In this case, Symfony Flex fails with `The "assets/controllers" directory does not exist` and does not add `@symfony/stimulus-bundle` to your `importmap.php`.

Create the directory if needed:

```bash
mkdir -p assets/controllers
touch assets/controllers/.gitignore
```

Then declare the Symfony UX controllers used by the admin panel, with the same autoimported stylesheets as the prebuilt assets:

{% code title="assets/controllers.json" lineNumbers="true" %}
```json
{
    "controllers": {
        "@symfony/ux-autocomplete": {
            "autocomplete": {
                "enabled": true,
                "fetch": "eager",
                "autoimport": {
                    "tom-select/dist/css/tom-select.default.css": false,
                    "tom-select/dist/css/tom-select.bootstrap4.css": false,
                    "tom-select/dist/css/tom-select.bootstrap5.css": true
                }
            }
        },
        "@symfony/ux-live-component": {
            "live": {
                "enabled": true,
                "fetch": "eager",
                "autoimport": {
                    "@symfony/ux-live-component/dist/live.min.css": true
                }
            }
        }
    },
    "entrypoints": []
}
```
{% endcode %}

Make sure StimulusBundle and Stimulus are in your `importmap.php`:

```bash
php bin/console importmap:require @symfony/stimulus-bundle @hotwired/stimulus
```

The `@symfony/ux-autocomplete` and `@symfony/ux-live-component` packages also need their importmap entries (such as `tom-select` and the `tom-select/dist/css/*.css` files). Symfony Flex adds them when it installs these packages; if one is missing, add it with `php bin/console importmap:require`.

### Loading your importmap in the admin panel

Set the importmap entrypoint that starts your Stimulus application:

{% tabs %}
{% tab title="YAML" %}
{% code title="config/packages/sylius_bootstrap_admin_ui.yaml" lineNumbers="true" %}
```yaml
sylius_bootstrap_admin_ui:
    importmap_entrypoint: app
```
{% endcode %}
{% endtab %}

{% tab title="PHP" %}
{% code title="config/packages/sylius_bootstrap_admin_ui.php" lineNumbers="true" %}
```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('sylius_bootstrap_admin_ui', [
        'importmap_entrypoint' => 'app',
    ]);
};
```
{% endcode %}
{% endtab %}
{% endtabs %}

Both `symfony_ux` hookables then stop loading the prebuilt Stimulus application and Symfony UX stylesheets, and your importmap is loaded instead.
It is loaded in the `<head>`: the stylesheets imported by your JavaScript (Tom Select, Live Components, your own CSS) are rendered with the page, which avoids a flash of unstyled content.

{% hint style="info" %}
The option sets the `entrypoint` configuration of both `symfony_ux` hookables. You can also set it per hook with Twig Hooks:

```yaml
sylius_twig_hooks:
    hooks:
        'sylius_admin.base#stylesheets':
            symfony_ux: { configuration: { entrypoint: 'app' } }
        'sylius_admin.base#javascripts':
            symfony_ux: { configuration: { entrypoint: 'app' } }
```
{% endhint %}

### Starting the Stimulus application

The StimulusBundle recipe starts the Stimulus application of your importmap entrypoint:

{% code title="assets/stimulus_bootstrap.js" lineNumbers="true" %}
```js
import { startStimulusApp } from '@symfony/stimulus-bundle';

const app = startStimulusApp();
// register any custom, 3rd party controllers here
// app.register('some_controller_name', SomeImportedController);
```
{% endcode %}

{% code title="assets/app.js" lineNumbers="true" %}
```js
import './stimulus_bootstrap.js';
// ...
```
{% endcode %}

{% hint style="info" %}
Older versions of the recipe name this file `assets/bootstrap.js`.
{% endhint %}

The controllers declared in `assets/controllers.json`, the ones in your `assets/controllers/` directory and the ones of the package (see below) are registered automatically.

## Stimulus controllers

The package provides the following Stimulus controllers:

| Identifier          | Used by                                                                      |
|---------------------|------------------------------------------------------------------------------|
| `copy-to-clipboard` | the [copy to clipboard](components/copy-to-clipboard.md) components          |
| `theme-switcher`    | the theme switcher of the navbar                                             |

They are registered by the prebuilt `symfony_ux` Stimulus application.
When you use your own Stimulus application instead (the `importmap_entrypoint` option), the package registers them in it: it exposes its `assets/controllers/` directory to AssetMapper and adds it to the `stimulus.controller_paths` option, next to your `assets/controllers/` directory. Nothing else is needed.

{% hint style="warning" %}
Do not load the prebuilt `symfony_ux` Stimulus application and your own one on the same page: both would connect these controllers (and the Symfony UX ones) to the same elements, so the theme switcher for instance would toggle twice on each click.
The `importmap_entrypoint` option takes care of it.
{% endhint %}

### Versions that do not register their controllers

Older versions of the package do not register their controllers in your Stimulus application: the matching components are rendered but do nothing (for instance, the dark/light theme button of the navbar), without any error.
Do what newer versions do in your configuration: StimulusBundle then registers them with their file names (`copy-to-clipboard`, `theme-switcher`).

{% code title="config/packages/asset_mapper.yaml" lineNumbers="true" %}
```yaml
framework:
    asset_mapper:
        paths:
            assets/: ''
            vendor/sylius/bootstrap-admin-ui/assets/controllers: '@sylius/bootstrap-admin-ui/controllers'
```
{% endcode %}

{% code title="config/packages/stimulus.yaml" lineNumbers="true" %}
```yaml
stimulus:
    controller_paths:
        - '%kernel.project_dir%/assets/controllers'
        - '%kernel.project_dir%/vendor/sylius/bootstrap-admin-ui/assets/controllers'
```
{% endcode %}

Remove this configuration once you upgrade to a version that registers its controllers.
