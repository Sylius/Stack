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

namespace Tests\Sylius\AdminUi\Unit\Twig\Component;

use PHPUnit\Framework\TestCase;
use Sylius\AdminUi\Twig\Component\GridComponent;
use Sylius\Component\Grid\Data\DataProviderInterface;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Resource\Grid\View\Factory\ContextualGridViewFactory;
use Sylius\Resource\Metadata\Registry;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class GridComponentTest extends TestCase
{
    /** Some versions of LiveComponent serve the component on the default route even if it has its own one */
    public function testItCannotBeUpdatedFromTheDefaultRouteOfTheLiveComponents(): void
    {
        $component = $this->createComponent(['_route' => 'ux_live_component']);

        $this->expectException(NotFoundHttpException::class);

        $component->denyAccessFromAnotherRoute();
    }

    /**
     * @dataProvider provideAdminRoutes
     *
     * @param array<string, string> $attributes
     */
    public function testItCanBeUpdatedFromTheRouteOfTheAdminPanel(array $attributes): void
    {
        $this->expectNotToPerformAssertions();

        $this->createComponent($attributes)->denyAccessFromAnotherRoute();
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function provideAdminRoutes(): iterable
    {
        yield 'route' => [['_route' => 'sylius_admin_ui_live_component']];
        yield 'localized route' => [['_route' => 'sylius_admin_ui_live_component.en', '_canonical_route' => 'sylius_admin_ui_live_component']];
    }

    public function testItRemovesTheInvalidUtf8ValuesFromItsProps(): void
    {
        $values = ['valid' => 'é', 'invalid' => "\xFF", "\xFF" => 'invalid_name', 'nested' => ['valid' => 1, 'invalid' => "\xFF"]];
        $expected = ['valid' => 'é', 'nested' => ['valid' => 1]];

        self::assertSame(
            ['gridName' => 'app_book', 'gridVariables' => $expected, 'queryParameters' => $expected],
            $this->createComponent([])->removeInvalidUtf8Values(['gridName' => 'app_book', 'gridVariables' => $values, 'queryParameters' => $values]),
        );
    }

    /** @param array<string, string> $attributes */
    private function createComponent(array $attributes): GridComponent
    {
        $requestStack = new RequestStack();
        $requestStack->push(new Request(attributes: $attributes));

        $component = new GridComponent(
            new ContextualGridViewFactory(new class() implements DataProviderInterface {
                public function getData(Grid $grid, Parameters $parameters): array
                {
                    return [];
                }
            }),
            new Registry(),
        );
        $component->setRequestStack($requestStack);

        return $component;
    }
}
