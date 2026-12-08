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

use Sylius\Component\Grid\Definition\Filter;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\TwigHooks\Registry\HookablesRegistry;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

/**
 * The test application enables "sylius_admin_ui.active_filters".
 */
final class ActiveFiltersTest extends KernelTestCase
{
    private const URL = '/books?criteria[search][value]=dune&criteria[available]=true&page=2&limit=20';

    public function testTheBarIsHookedAboveTheFilters(): void
    {
        /** @var HookablesRegistry $registry */
        $registry = self::getContainer()->get('sylius_twig_hooks.registry.hookables');
        $hookables = $registry->getEnabledFor('sylius_admin.common.index.content.grid');

        self::assertSame(['active_filters', 'filters'], \array_slice(array_map(static fn ($hookable): string => $hookable->name, $hookables), 0, 2));
        self::assertSame('@SyliusBootstrapAdminUi/shared/crud/index/content/grid/active_filters.html.twig', $hookables[0]->template);
    }

    public function testTheBarListsTheCriteriaEachRemovable(): void
    {
        $crawler = $this->crawl(self::URL, <<<'TWIG'
            {% include '@SyliusBootstrapAdminUi/shared/crud/index/content/grid/active_filters.html.twig' with {hookable_metadata: {context: {resources: {definition: grid}}}} %}
            TWIG, ['grid' => $this->grid()]);

        $bar = $crawler->filter('[data-test-active-filters]');
        self::assertCount(1, $bar);

        $items = $bar->filter('.tag');
        self::assertSame(['search', 'available'], $items->each(static fn (Crawler $item): ?string => $item->attr('data-test-active-filter')));
        self::assertSame(['Available'], $items->last()->filter('strong')->each(static fn (Crawler $label): string => $label->text()));
        self::assertSame('/books?limit=20&criteria%5Bavailable%5D=true', $items->first()->filter('a.btn-close')->attr('href'));
        self::assertSame('/books?limit=20', $bar->filter('[data-test-clear-active-filters]')->attr('href'));
    }

    public function testNothingIsRenderedWithoutCriteria(): void
    {
        $crawler = $this->crawl('/books', <<<'TWIG'
            {% include '@SyliusBootstrapAdminUi/shared/crud/index/content/grid/active_filters.html.twig' with {hookable_metadata: {context: {resources: {definition: grid}}}} %}
            TWIG, ['grid' => $this->grid()]);

        self::assertCount(0, $crawler->filter('[data-test-active-filters]'));
    }

    private function grid(): Grid
    {
        $grid = Grid::fromCodeAndDriverConfiguration('app_book', 'doctrine/orm', []);

        $search = Filter::fromNameAndType('search', 'string');
        $search->setLabel('sylius.ui.search');
        $grid->addFilter($search);

        $category = Filter::fromNameAndType('category', 'select');
        $category->setLabel('Category');
        $category->setFormOptions(['choices' => ['Science-fiction' => 'science-fiction', 'Fantasy' => 'fantasy']]);
        $grid->addFilter($category);

        $available = Filter::fromNameAndType('available', 'boolean');
        $available->setLabel('Available');
        $grid->addFilter($available);

        return $grid;
    }

    /**
     * Renders the template within the grid page of the given URL.
     *
     * @param array<string, mixed> $context
     */
    private function crawl(string $url, string $template, array $context = []): Crawler
    {
        $request = Request::create($url);
        $request->attributes->set('_route', 'app_book_index');
        $request->attributes->set('_route_params', []);

        /** @var RequestStack $requestStack */
        $requestStack = self::getContainer()->get('request_stack');
        $requestStack->push($request);

        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        return new Crawler($twig->createTemplate($template)->render($context));
    }
}
