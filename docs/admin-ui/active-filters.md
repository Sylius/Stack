---
description: >-
  The criteria that filter a grid, each removable on its own, visible even when the filters panel is collapsed.
---

# Active filters

The criteria that filter a grid are listed above it, each with a link removing it, plus a link removing them all. They
stay visible when the filters panel is collapsed. They are rendered by
[Shadcn Admin UI](../shadcn-admin-ui/getting-started.md) and [Bootstrap Admin UI](../bootstrap-admin-ui/getting-started.md).

![With Shadcn Admin UI: the number of criteria in the collapsed filters panel, and the criteria below its trigger](../.gitbook/assets/admin-ui-active-filters-shadcn.png)

![With Bootstrap Admin UI: the criteria in a bar above the filters panel](../.gitbook/assets/admin-ui-active-filters-bootstrap.png)

The list is disabled by default:

{% code title="config/packages/sylius_admin_ui.yaml" lineNumbers="true" %}
```yaml
sylius_admin_ui:
    active_filters: true
```
{% endcode %}

It requires `sylius/grid-bundle`. Nothing to configure on the grids: every enabled filter is supported.

## What is listed

One item per criterion of the request (`criteria[<filter>]`) that filters the grid:

* Criteria of unknown or disabled filters are ignored, as the grid ignores them. So are empty ones (`criteria[search][value]=`).
* A multiple criterion (`criteria[author][]=1&criteria[author][]=2`) gives one item per value. Removing the last one
  removes the criterion.
* The label is the translated label of the filter, or its humanized name when the label is hidden (`false`):
  `createdAt` gives `Created at`.

The value is written the way the filter shows it:

| Filter type | Value |
|---|---|
| `string` | the value, preceded by the translated comparison when the request sets it (`Starts with "dun"`); `Empty` or `Not empty` alone |
| `boolean`, `exists` | `sylius.ui.yes_label` or `sylius.ui.no_label` |
| `enum` | the `choice_label` form option (callable), else the `trans()` of an enum implementing `TranslatableInterface`, else the translated case name |
| `entity` | the entity loaded by id (requires `doctrine/persistence`), labelled with the `choice_label` form option (property path or callable), else `__toString()`, else the id |
| `select` | the translated label of the value in the `choices` form option |
| `date` | `From 1/2/26`, `Until 3/4/26` or `From 1/2/26 to 3/4/26`, the dates (and times when given) formatted for the locale with `ext-intl`, `Y-m-d` otherwise |
| `numeric_range`, `money` | `≥ 10 ≤ 20` (`>` and `<` for `money` and with `inclusive_from` or `inclusive_to` set to `false`), followed by the currency for `money` |
| any other type | its non-empty scalar values, comma separated |

Each item links to the current page without its criterion, or without its value for a multiple criterion. The "Clear
all" link removes every criterion. Both keep the other query parameters (`limit`, `sorting`...) and drop `page`.

## Rendering

| Admin UI | Hook | Hookable | What |
|---|---|---|---|
| Shadcn Admin UI | `sylius_admin.common.index.content.grid.filters#trigger` | `active_filters` | the number of items, in the trigger of the filters panel |
| Shadcn Admin UI | `sylius_admin.common.index.content.grid.filters#summary` | `active_filters` | the items, between the trigger and the form of the panel |
| Bootstrap Admin UI | `sylius_admin.common.index.content.grid` (priority 50) | `active_filters` | the items, in a bar above the filters panel |

With Shadcn Admin UI, the filters panel stays collapsed on load while the items list the criteria, and their number
replaces the dot of its trigger. Set the `open` and `indicator` options of the `filters` hookable to change that:

{% code title="config/packages/sylius_twig_hooks.yaml" lineNumbers="true" %}
```yaml
sylius_twig_hooks:
    hooks:
        'sylius_admin.common.index.content.grid':
            filters:
                configuration:
                    open: true
```
{% endcode %}

To render the items somewhere else, disable the `active_filters` hookables and call the `sylius_admin_ui_active_filters(grid)`
Twig function in your template. It returns `null` when the list is disabled or no criterion filters the grid, or:

```php
[
    'filters' => [
        ['name' => 'category', 'label' => 'Category', 'value' => 'Science-fiction', 'remove_url' => '...'],
        ['name' => 'author', 'label' => 'Author', 'value' => 'Frank Herbert', 'remove_url' => '...'],
    ],
    'clear_url' => '...',
]
```
