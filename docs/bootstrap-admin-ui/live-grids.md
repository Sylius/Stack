---
description: >-
    How Bootstrap Admin UI renders a grid in a Live Component.
---

# Live grids

A grid can be rendered in a Live Component using the `ComponentWithGridTrait` of SyliusGridBundle (experimental).
The `@SyliusBootstrapAdminUi/shared/components/grid/data_table.html.twig` template renders it as the data table of the
index pages: filters applied as you type (with a "Reset" button), sorting, pagination and the number of results per
page dispatch the component actions instead of following links.

The grid context of SyliusResourceBundle gives the resource and the section to the action templates (e.g. to guess
the route of the `show` action), as the request of the page is not available anymore during the live re-renders:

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

```twig
{{ component('app_book_grid', {
    gridVariables: {bookId: book.id},
    fixedCriteria: {author: {type: 'equal', value: book.authorName}},
    hiddenFields: ['authorName'],
}) }}
```

`fixedCriteria` always apply and their filters are not rendered. `hiddenFields` are not rendered and the sorting on
them is ignored (e.g. the author column of the author's books). Both are set by the page: the user cannot change them,
and they are not part of the URL. `gridVariables` are available as `variables` in the expressions of the grid
(e.g. `"@=variables['bookId']"`).

The `live` argument of the `pagination.simple`, `pagination.number_of_results_selector` and `table.headers` macros
renders the same live controls in your own templates. Pass the `fields` variable of the component to the
`table.headers` and `table.row` macros to leave the hidden fields out.
