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

namespace Tests\Sylius\ShadcnAdminUi\Functional;

use Sylius\Component\Grid\Definition\Field;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Component\Grid\View\GridView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\ParameterBag;

final class TableMacroTest extends KernelTestCase
{
    use RendersTwigTrait;

    public function testTheTableMacrosRenderTheGivenFieldsOnly(): void
    {
        $grid = $this->createGridView();
        $fields = $grid->getDefinition()->getEnabledFields();
        unset($fields['author']);

        $crawler = $this->crawl(<<<'TWIG'
            {% import '@SyliusShadcnAdminUi/shared/helper/table.html.twig' as table %}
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
            {% import '@SyliusShadcnAdminUi/shared/helper/table.html.twig' as table %}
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
}
