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

namespace Tests\Sylius\BootstrapAdminUi\Functional;

use Pagerfanta\Adapter\ArrayAdapter;
use Pagerfanta\Pagerfanta;
use Sylius\Component\Grid\Definition\Field;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Component\Grid\View\GridView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

final class LiveGridMacrosTest extends KernelTestCase
{
    public function testTheLivePaginationDispatchesComponentActions(): void
    {
        $this->pushRequest();

        $crawler = $this->crawl(<<<'TWIG'
            {% import '@SyliusBootstrapAdminUi/shared/helper/pagination.html.twig' as pagination %}
            {{ pagination.simple(paginator, {}, true) }}
            TWIG, ['paginator' => $this->createPaginator(25, 10, 2)]);

        self::assertCount(0, $crawler->filter('a'));
        self::assertSame('previousPage', $crawler->filter('button[rel="prev"]')->attr('data-live-action-param'));
        self::assertSame('nextPage', $crawler->filter('button[rel="next"]')->attr('data-live-action-param'));

        $page = $crawler->filter('button[data-live-action-param="changePage"][data-live-page-param="3"]');
        self::assertSame('live#action:prevent', $page->attr('data-action'));
        self::assertSame('2', trim($crawler->filter('[aria-current="page"]')->text()));
    }

    public function testTheLiveNumberOfResultsSelectorDispatchesTheChangeLimitAction(): void
    {
        $crawler = $this->crawl(<<<'TWIG'
            {% import '@SyliusBootstrapAdminUi/shared/helper/pagination.html.twig' as pagination %}
            {{ pagination.number_of_results_selector(paginator, [10, 25, 50], true) }}
            TWIG, ['paginator' => $this->createPaginator(25, 10, 1)]);

        $items = $crawler->filter('button.dropdown-item[data-live-action-param="changeLimit"]');
        self::assertSame(['25', '50'], $items->each(static fn (Crawler $item): ?string => $item->attr('data-live-limit-param')));
        self::assertSame('live#action', $items->first()->attr('data-action'));
    }

    public function testTheTableMacrosRenderTheGivenFieldsOnly(): void
    {
        $grid = $this->createGridView();
        $fields = $grid->getDefinition()->getEnabledFields();
        unset($fields['author']);

        $crawler = $this->crawl(<<<'TWIG'
            {% import '@SyliusBootstrapAdminUi/shared/helper/table.html.twig' as table %}
            <table>
                <thead><tr>{{ table.headers(grid, grid.definition, request_attributes, true, fields) }}</tr></thead>
                <tbody>{% for row in grid.data %}{{ table.row(grid, grid.definition, row, fields) }}{% endfor %}</tbody>
            </table>
            TWIG, ['grid' => $grid, 'request_attributes' => new ParameterBag(), 'fields' => $fields]);

        self::assertSame(['sylius-table-column-title'], $this->columnClasses($crawler));
        self::assertSame(['Dune'], $crawler->filter('tbody td')->each(static fn (Crawler $cell): string => trim($cell->text())));
    }

    public function testTheTableMacrosRenderTheEnabledFieldsWithoutGivenFields(): void
    {
        $crawler = $this->crawl(<<<'TWIG'
            {% import '@SyliusBootstrapAdminUi/shared/helper/table.html.twig' as table %}
            <table>
                <thead><tr>{{ table.headers(grid, grid.definition, request_attributes, true) }}</tr></thead>
                <tbody>{% for row in grid.data %}{{ table.row(grid, grid.definition, row) }}{% endfor %}</tbody>
            </table>
            TWIG, ['grid' => $this->createGridView(), 'request_attributes' => new ParameterBag()]);

        self::assertSame(['sylius-table-column-title', 'sylius-table-column-author'], $this->columnClasses($crawler));
        self::assertSame(['Dune', 'Frank Herbert'], $crawler->filter('tbody td')->each(static fn (Crawler $cell): string => trim($cell->text())));
    }

    /**
     * @return list<string>
     */
    private function columnClasses(Crawler $crawler): array
    {
        return $crawler->filter('thead th')->each(static function (Crawler $header): string {
            preg_match('/sylius-table-column-\S+/', (string) $header->attr('class'), $matches);

            return $matches[0] ?? '';
        });
    }

    /** A grid with the "title" and "author" enabled fields, and the disabled "notes" field. */
    private function createGridView(): GridView
    {
        $definition = Grid::fromCodeAndDriverConfiguration('app_book', 'doctrine/orm', []);

        foreach (['title' => 'Title', 'author' => 'Author', 'notes' => 'Notes'] as $name => $label) {
            $field = Field::fromNameAndType($name, 'string');
            $field->setLabel($label);
            $field->setSortable($name);
            $definition->addField($field);
        }
        $definition->getField('notes')->setEnabled(false);

        $book = new \stdClass();
        $book->title = 'Dune';
        $book->author = 'Frank Herbert';
        $book->notes = 'Arrakis';

        return new GridView([$book], $definition, new Parameters());
    }

    /**
     * @param array<string, mixed> $context
     */
    private function crawl(string $template, array $context = []): Crawler
    {
        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        return new Crawler($twig->createTemplate($template)->render($context));
    }

    /** Pagerfanta generates the URLs of the pages from the current request, even when the live view does not use them. */
    private function pushRequest(): void
    {
        $request = Request::create('/admin');
        $request->attributes->set('_route', 'sylius_admin_ui_dashboard');
        $request->attributes->set('_route_params', []);

        /** @var RequestStack $requestStack */
        $requestStack = self::getContainer()->get('request_stack');
        $requestStack->push($request);
    }

    /**
     * @return Pagerfanta<int>
     */
    private function createPaginator(int $nbResults, int $maxPerPage, int $currentPage): Pagerfanta
    {
        $paginator = new Pagerfanta(new ArrayAdapter(range(1, $nbResults)));
        $paginator->setMaxPerPage($maxPerPage);
        $paginator->setCurrentPage($currentPage);

        return $paginator;
    }
}
