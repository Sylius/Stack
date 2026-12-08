---
description: >-
  A colored strip and a badge reminding which environment the admin panel runs in.
---

# Environment indicator

A colored strip on top of every admin page, and a badge in the navbar and on the login page, so nobody mistakes
staging for production. It is rendered by [Shadcn Admin UI](../shadcn-admin-ui/getting-started.md) and
[Bootstrap Admin UI](../bootstrap-admin-ui/getting-started.md).

![The strip and the badge of the dev environment](../.gitbook/assets/admin-ui-environment.png)

![The badge on the login page](../.gitbook/assets/admin-ui-environment-login.png)

The indicator is disabled by default:

{% code title="config/packages/sylius_admin_ui.yaml" lineNumbers="true" %}
```yaml
sylius_admin_ui:
    environment:
        enabled: true
```
{% endcode %}

With this configuration, the `dev`, `test`, `staging` and `preprod` environments show the indicator. Any other one,
such as `prod`, shows nothing.

## Configuration

{% code title="config/packages/sylius_admin_ui.yaml" lineNumbers="true" %}
```yaml
sylius_admin_ui:
    environment:
        enabled: true
        name: '%env(default:kernel.environment:APP_STAGE)%'
        environments:
            dev: { color: 'oklch(55.3% 0.195 38.402)' }
            staging: { label: 'Staging', color: '#2563eb', foreground: '#fff' }
            preprod: { color: '#2563eb' }
```
{% endcode %}

* `name` is the current environment. It defaults to `%kernel.environment%`. Use an environment variable when a
  pre-production server runs with `APP_ENV=prod`.
* `environments` lists the environments that show the indicator. Defining it replaces the default list.
* The name is matched case-sensitively. `label` defaults to the upper-cased name, `foreground` to `#fff`.
* `color` and `foreground` accept any CSS color, but not the characters `; { } < > " ' \`. Colors coming from an
  `%env()%` placeholder skip the configuration check, so they are checked again when rendered: an
  `InvalidArgumentException` names the environment.

## Rendering

The admin UIs declare one `environment` hookable in each of these hooks:

| Hook | Template | Configuration |
|---|---|---|
| `sylius_admin.base#stylesheets` | `shared/environment/strip.html.twig` | |
| `sylius_admin.common.component.navbar.menu` (priority 100) | `shared/environment/badge.html.twig` | `placement: navbar` |
| `sylius_admin.security.login.page` (priority 1000) | `shared/environment/badge.html.twig` | `placement: login` |

The strip is a self-contained inline `<style>`: a 4px bar at the top of the viewport, hidden on print. It defines the
CSS variables `--sylius-environment` and `--sylius-environment-foreground` on `:root`. The badge defines the same
variables on its own `style` attribute, so it keeps its colors without the strip. It shows a server icon and the label,
with a translated title (`sylius.ui.environment`).

Hide one placement by disabling its hookable, for instance the strip:

{% code title="config/packages/sylius_twig_hooks.yaml" lineNumbers="true" %}
```yaml
sylius_twig_hooks:
    hooks:
        'sylius_admin.base#stylesheets':
            environment:
                enabled: false
```
{% endcode %}

Your own templates can use the `sylius_admin_ui_environment()` Twig function. It returns
`{name, label, color, foreground}`, or `null` when the indicator is disabled or the current environment is not listed.
