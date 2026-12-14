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

namespace Sylius\AdminUi\Twig\Component;

use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait;
use Sylius\Component\Grid\View\GridViewInterface;
use Sylius\Resource\Grid\View\Factory\ContextualGridViewFactoryInterface;
use Sylius\Resource\Grid\View\GridContext;
use Sylius\Resource\Metadata\RegistryInterface;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Generic live grid of the admin panel, registered as the "sylius_admin_ui:grid" live component by the admin UI themes,
 * which provide its template. Rendered on the index pages when "sylius_admin_ui.grid.live" is enabled.
 * The grid, the resource and the section are given by the page, and the user cannot change them.
 *
 * @experimental
 */
final class GridComponent
{
    use ComponentWithGridTrait;
    use DefaultActionTrait;

    #[LiveProp]
    public string $gridName;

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
        return $this->gridName;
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
