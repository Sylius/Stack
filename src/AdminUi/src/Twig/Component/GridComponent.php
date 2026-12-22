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
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\TwigComponent\Attribute\PreMount;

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

    /** Part of the routes of the admin panel, so that its firewall and access control apply to the live updates */
    public const ROUTE = 'sylius_admin_ui_live_component';

    #[LiveProp]
    public string $gridName;

    #[LiveProp]
    public string $resourceAlias;

    #[LiveProp]
    public ?string $section = null;

    /**
     * The query parameters of the page, given to the data provider as for the regular grids. The user cannot change them.
     * Those managed by the live grid (page, criteria, sorting and limit) are ignored, as they have their own props.
     *
     * @var array<string, mixed>
     */
    #[LiveProp]
    public array $queryParameters = [];

    public function __construct(
        private readonly ContextualGridViewFactoryInterface $contextualGridViewFactory,
        private readonly RegistryInterface $metadataRegistry,
    ) {
    }

    /**
     * The props are encoded as JSON: the values that are not valid UTF-8 (e.g. "?foo=%FF") cannot be part of them.
     * Runs after the grid variables are captured from the route parameters.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    #[PreMount(priority: -10)]
    public function removeInvalidUtf8Values(array $data): array
    {
        foreach (['gridVariables', 'queryParameters'] as $prop) {
            if (is_array($data[$prop] ?? null)) {
                $data[$prop] = self::filterValidUtf8($data[$prop]);
            }
        }

        return $data;
    }

    /**
     * The default route of the live components is not covered by the access control of the admin panel, and not all the
     * versions of LiveComponent refuse to serve on it a component which has its own route.
     */
    #[PostHydrate]
    public function denyAccessFromAnotherRoute(): void
    {
        $request = $this->requestStack?->getMainRequest();
        if (null === $request) {
            return;
        }

        $route = $request->attributes->get('_canonical_route') ?? $request->attributes->get('_route');
        if (self::ROUTE !== $route) {
            throw new NotFoundHttpException(sprintf('The live grid is only served by the "%s" route.', self::ROUTE));
        }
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
        $parameters = new Parameters(array_replace(
            array_diff_key($this->queryParameters, array_flip(['page', 'criteria', 'sorting', 'limit'])),
            $parameters->all(),
        ));

        return $this->contextualGridViewFactory->create($gridDefinition, $parameters, new GridContext(
            metadata: $this->metadataRegistry->get($this->resourceAlias),
            section: $this->section,
            variables: $this->gridVariables,
        ));
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return array<array-key, mixed>
     */
    private static function filterValidUtf8(array $values): array
    {
        $validValues = [];

        foreach ($values as $key => $value) {
            if (!mb_check_encoding((string) $key, 'UTF-8') || (is_string($value) && !mb_check_encoding($value, 'UTF-8'))) {
                continue;
            }

            $validValues[$key] = is_array($value) ? self::filterValidUtf8($value) : $value;
        }

        return $validValues;
    }
}
