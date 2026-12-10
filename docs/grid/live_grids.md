---
description: >-
    How to render a grid in a Live Component.
---

# Live grids

{% hint style="warning" %}
The `ComponentWithGridTrait` is experimental.
{% endhint %}

A grid can be rendered in a [Live Component](https://symfony.com/bundles/ux-live-component/current/index.html) using
the `ComponentWithGridTrait`: filters applied as you type (with a "Reset" button), sorting, pagination and the number
of results per page dispatch the component actions instead of following links, and the page is not reloaded.

Both admin UIs ship a template that renders it as the data table of their index pages:

| Admin UI                                    | Template                                                              |
|---------------------------------------------|-----------------------------------------------------------------------|
| [Bootstrap Admin UI](../bootstrap-admin-ui/getting-started.md) | `@SyliusBootstrapAdminUi/shared/components/grid/data_table.html.twig` |
| [Shadcn Admin UI](../shadcn-admin-ui/getting-started.md)       | `@SyliusShadcnAdminUi/shared/components/grid/data_table.html.twig`    |

## Creating the component

```php
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait;
use Sylius\Component\Grid\View\GridViewInterface;
use Sylius\Resource\Grid\View\Factory\ContextualGridViewFactoryInterface;
use Sylius\Resource\Grid\View\GridContext;
use Sylius\Resource\Metadata\RegistryInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent(name: 'app_book_grid', template: '@SyliusBootstrapAdminUi/shared/components/grid/data_table.html.twig')]
final class BookGridComponent
{
    use ComponentWithGridTrait;
    use DefaultActionTrait;

    public function __construct(
        private readonly ContextualGridViewFactoryInterface $contextualGridViewFactory,
        private readonly RegistryInterface $metadataRegistry,
    ) {
    }

    protected function getGridName(): string
    {
        return BookGrid::class;
    }

    protected function createGridView(Grid $gridDefinition, Parameters $parameters): GridViewInterface
    {
        return $this->contextualGridViewFactory->create($gridDefinition, $parameters, new GridContext(
            metadata: $this->metadataRegistry->get('app.book'),
            section: 'admin',
            variables: $this->gridVariables,
        ));
    }
}
```

`getGridName()` returns the name of the grid (its class name for a grid class, or its code). By default, the grid view
is built with the `gridVariables` only. Overriding `createGridView()` with the grid context of SyliusResourceBundle
gives the resource and the section to the action templates of the admin UIs (e.g. to guess the route of the `show`
action), as the request of the page is not available anymore during the live re-renders.

## Rendering the component

```twig
{{ component('app_book_grid', {
    gridVariables: {bookId: book.id},
    fixedCriteria: {author: {type: 'equal', value: book.authorName}},
    hiddenFields: ['authorName'],
}) }}
```

The props set by the page:

| Prop            | Default                      | Effect                                                                                                      |
|-----------------|------------------------------|-------------------------------------------------------------------------------------------------------------|
| `gridVariables` | route parameters of the page | Available as `variables` in the expressions of the grid (e.g. `"@=variables['bookId']"`)                    |
| `fixedCriteria` | `[]`                         | Criteria that always apply; their filters are not rendered and they are kept when the filters are reset     |
| `hiddenFields`  | `[]`                         | Fields that are not rendered; the sorting on them is ignored (e.g. the author column of the author's books) |
| `urlPrefix`     | `null`                       | Prefixes the URL parameters (`related_page`, `related_criteria`… with `related`), for several grids on one page |
| `syncWithUrl`   | `true`                       | `false` keeps the page, criteria, sorting and limit out of the URL                                          |

The user cannot change `fixedCriteria` and `hiddenFields`, and they are not part of the URL.

The demo renders the books of the same author on the book page (`app/Twig/Component/LiveBookGridComponent.php`).

## Writing your own template

The template gets the `grid` view, the `fields` (the enabled fields, without the hidden ones) and the `filters` (the
enabled filters, without the fixed ones) of the component. `this.hasActiveCriteria` tells whether a filter has a
value.

The macros of both admin UIs have the same signatures, under `@SyliusBootstrapAdminUi` or `@SyliusShadcnAdminUi`.
Their `live` argument renders buttons dispatching the component actions instead of links:

| Macro                                                                    | Template                         | Live action     |
|--------------------------------------------------------------------------|----------------------------------|-----------------|
| `simple(paginator, options = {}, live = false)`                          | `shared/helper/pagination.html.twig` | `changePage`    |
| `number_of_results_selector(paginator, pagination_limits, live = false)` | `shared/helper/pagination.html.twig` | `changeLimit`   |
| `headers(grid, definition, request_attributes, live = false, fields = null)` | `shared/helper/table.html.twig`  | `changeSorting` |

Pass the `fields` variable of the component to the `headers` and `row(grid, definition, row, fields = null)` macros
to leave the hidden fields out. `results_count(paginator)` renders the "Showing x to y of z entries" line.

A minimal template with Shadcn Admin UI, without filters:

```twig
{% import '@SyliusShadcnAdminUi/shared/helper/table.html.twig' as table %}
{% import '@SyliusShadcnAdminUi/shared/helper/pagination.html.twig' as pagination %}

{% set data = grid.data %}
{% set definition = grid.definition %}

<div {{ attributes.defaults({class: 'space-y-4'}) }}>
    <twig:shadcn:Card class="gap-0 py-0" data-loading="addClass(opacity-60)">
        <twig:shadcn:Table>
            <twig:shadcn:Table:Header>
                <twig:shadcn:Table:Row>{{ table.headers(grid, definition, app.request.attributes, true, fields) }}</twig:shadcn:Table:Row>
            </twig:shadcn:Table:Header>
            <twig:shadcn:Table:Body>
                {% for row in data %}
                    {{ table.row(grid, definition, row, fields) }}
                {% endfor %}
            </twig:shadcn:Table:Body>
        </twig:shadcn:Table>

        <div class="flex flex-wrap items-center gap-2 border-t px-4 py-2.5">
            <div class="text-sm text-muted-foreground">{{ pagination.results_count(data) }}</div>
            <div class="ms-auto">{{ pagination.simple(data, {}, true) }}</div>
        </div>
    </twig:shadcn:Card>
</div>
```

The filters form of the default templates is `shared/components/grid/filters.html.twig`, included with the `grid`,
the `filters` and `active` (`this.hasActiveCriteria`).
