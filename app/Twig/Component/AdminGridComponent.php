<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Twig\Component;

use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait;
use Sylius\Component\Grid\View\GridViewInterface;
use Sylius\Resource\Grid\View\Factory\ContextualGridViewFactoryInterface;
use Sylius\Resource\Grid\View\GridContext;
use Sylius\Resource\Metadata\RegistryInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Renders the grid of any index page as a live grid (see templates/shared/crud/index/content/grid/live_data_table.html.twig).
 * The grid, the resource and the section come from the grid view of the page, and the user cannot change them.
 */
// bin/switch-admin-ui rewrites the template namespace for the Shadcn demo (both admin UIs have this template)
#[AsLiveComponent(name: 'app_admin_grid', template: '@SyliusBootstrapAdminUi/shared/components/grid/data_table.html.twig')]
final class AdminGridComponent
{
    use ComponentWithGridTrait;
    use DefaultActionTrait;

    #[LiveProp]
    public string $gridCode;

    #[LiveProp]
    public string $resourceAlias;

    #[LiveProp]
    public ?string $section = null;

    public function __construct(
        private readonly ContextualGridViewFactoryInterface $contextualGridViewFactory,
        private readonly RegistryInterface $metadataRegistry,
    ) {
    }

    protected function getGridName(): string
    {
        return $this->gridCode;
    }

    /**
     * The grid context tells the action templates which resource and section the grid displays (e.g. to build the
     * "update" links), without the request of the page, which is not available anymore during the live re-renders.
     */
    protected function createGridView(Grid $gridDefinition, Parameters $parameters): GridViewInterface
    {
        return $this->contextualGridViewFactory->create($gridDefinition, $parameters, new GridContext(
            metadata: $this->metadataRegistry->get($this->resourceAlias),
            section: $this->section,
            variables: $this->gridVariables,
        ));
    }
}
