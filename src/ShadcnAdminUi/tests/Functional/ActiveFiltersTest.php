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

use Sylius\Component\Grid\Definition\Filter;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Component\Grid\View\GridView;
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
    private const URL = '/admin/books?criteria[search][value]=dune&criteria[category][]=science-fiction&criteria[category][]=fantasy&criteria[available]=true&page=2&limit=20';

    private const TEMPLATE = <<<'TWIG'
        {% hook 'sylius_admin.common.index.content.grid.filters#trigger' with {resources: {definition: grid}} %}
        {% hook 'sylius_admin.common.index.content.grid.filters#summary' with {resources: {definition: grid}} %}
        TWIG;

    public function testTheTriggerShowsTheNumberOfActiveFilters(): void
    {
        $crawler = $this->crawl(self::URL, self::TEMPLATE, ['grid' => $this->grid()]);

        // One item per value of the multiple "category" criterion.
        self::assertSame('4', trim($crawler->filter('[data-test-active-filters-count]')->getNode(0)?->firstChild?->textContent ?? ''));
    }

    public function testTheSummaryListsTheCriteriaEachRemovable(): void
    {
        $crawler = $this->crawl(self::URL, self::TEMPLATE, ['grid' => $this->grid()]);

        $summary = $crawler->filter('[data-test-active-filters]');
        self::assertCount(1, $summary);
        // The test application runs in French.
        self::assertSame('Filtres actifs', $summary->attr('aria-label'));

        $items = $summary->filter('[data-test-active-filter]');
        self::assertSame(['search', 'category', 'category', 'available'], $items->each(static fn (Crawler $item): ?string => $item->attr('data-test-active-filter')));
        self::assertSame(
            ['dune', 'Science-fiction', 'Fantasy', 'Oui'],
            $items->each(static fn (Crawler $item): string => $item->filter('.truncate')->text()),
        );
        self::assertSame('Available :', $items->last()->filter('.font-medium')->text());

        // Each link keeps the other criteria and the limit, and drops the page.
        $links = $items->filter('a')->each(static fn (Crawler $link): ?string => $link->attr('href'));
        self::assertSame('/admin/books?limit=20&criteria%5Bcategory%5D%5B0%5D=science-fiction&criteria%5Bcategory%5D%5B1%5D=fantasy&criteria%5Bavailable%5D=true', $links[0]);
        self::assertSame('/admin/books?limit=20&criteria%5Bsearch%5D%5Bvalue%5D=dune&criteria%5Bcategory%5D%5B0%5D=fantasy&criteria%5Bavailable%5D=true', $links[1]);
        self::assertSame('Retirer le filtre Available : Oui', $items->last()->filter('a')->attr('title'));
        self::assertSame('/admin/books?limit=20', $summary->filter('[data-test-clear-active-filters]')->attr('href'));
    }

    public function testTheFiltersPanelStaysCollapsedAndLosesItsDotWhenTheCriteriaAreListed(): void
    {
        $crawler = $this->crawlFiltersPanel(self::URL);

        $panel = $crawler->filter('[data-controller="shadcn--collapsible"]');
        self::assertSame('closed', $panel->attr('data-state'));
        self::assertSame('false', $panel->filter('[data-shadcn--collapsible-target="trigger"]')->attr('aria-expanded'));
        self::assertCount(0, $panel->filter('[data-shadcn--collapsible-target="trigger"] .size-1\\.5.rounded-full'));
        self::assertCount(1, $panel->filter('[data-shadcn--collapsible-target="trigger"] [data-test-active-filters-count]'));
        self::assertCount(1, $panel->filter('[data-test-active-filters]'));
    }

    public function testTheFiltersPanelKeepsItsBehaviourWhenNoCriterionIsListed(): void
    {
        // The criterion is set but empty: nothing to list, so the panel opens on load and shows its dot, as before.
        $crawler = $this->crawlFiltersPanel('/admin/books?criteria[search][value]=');

        $panel = $crawler->filter('[data-controller="shadcn--collapsible"]');
        self::assertSame('open', $panel->attr('data-state'));
        self::assertCount(1, $panel->filter('[data-shadcn--collapsible-target="trigger"] .size-1\\.5.rounded-full'));
        self::assertCount(0, $panel->filter('[data-test-active-filters]'));
    }

    public function testNothingIsRenderedWithoutCriteria(): void
    {
        $crawler = $this->crawl('/admin/books?criteria[search][value]=', self::TEMPLATE, ['grid' => $this->grid()]);

        self::assertCount(0, $crawler->filter('[data-test-active-filters]'));
        self::assertCount(0, $crawler->filter('[data-test-active-filters-count]'));
    }

    private function crawlFiltersPanel(string $url): Crawler
    {
        $grid = $this->grid();
        $view = new GridView([], $grid, new Parameters(Request::create($url)->query->all()));

        return $this->crawl($url, <<<'TWIG'
            {% hook 'sylius_admin.common.index.content.grid' with {resources: resources} %}
            TWIG, ['resources' => $view]);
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
        $request->attributes->set('_route', 'app_admin_book_index');
        $request->attributes->set('_route_params', []);

        /** @var RequestStack $requestStack */
        $requestStack = self::getContainer()->get('request_stack');
        $requestStack->push($request);

        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        return new Crawler($twig->createTemplate($template)->render($context));
    }
}
