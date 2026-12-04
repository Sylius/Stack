---
description: >-
    How Bootstrap Admin UI renders a grid in a Live Component.
---

# Live grids

A grid can be rendered in a Live Component using the `ComponentWithGridTrait` of SyliusGridBundle (experimental).
The `@SyliusBootstrapAdminUi/shared/components/grid/data_table.html.twig` template renders it as the data table of the
index pages: filters applied as you type (with a "Reset" button), sorting, pagination and the number of results per
page dispatch the component actions instead of following links.

```php
use Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent(name: 'app_book_grid', template: '@SyliusBootstrapAdminUi/shared/components/grid/data_table.html.twig')]
final class BookGridComponent
{
    use ComponentWithGridTrait;
    use DefaultActionTrait;

    protected function getGridName(): string
    {
        return BookGrid::class;
    }
}
```

The `live` argument of the `pagination.simple`, `pagination.number_of_results_selector` and `table.headers` macros
renders the same live controls in your own templates.

The `create`, `show`, `update` and `delete` actions guess their routes from the grid context of SyliusResourceBundle
(`grid.gridContext`) when the grid view has one, as the request of the page is not available anymore during the live
re-renders. Otherwise, set the `link` option of the action.
