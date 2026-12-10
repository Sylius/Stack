---
description: >-
    How Bootstrap Admin UI renders a grid in a Live Component.
---

# Live grids

A grid can be rendered in a Live Component using the `ComponentWithGridTrait` of SyliusGridBundle (experimental).
The `@SyliusBootstrapAdminUi/shared/components/grid/data_table.html.twig` template renders it as the data table of the
index pages: filters applied as you type (with a "Reset" button), sorting, pagination and the number of results per
page dispatch the component actions instead of following links.

See [Live grids](../grid/live_grids.md) to create the component, render it and write your own template.
