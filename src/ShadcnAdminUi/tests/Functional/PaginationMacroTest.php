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

use Pagerfanta\Adapter\ArrayAdapter;
use Pagerfanta\Pagerfanta;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class PaginationMacroTest extends KernelTestCase
{
    use RendersTwigTrait;

    public function testResultsCountUsesThePluralForm(): void
    {
        self::assertSame('Affichage de 11 à 20 sur 25 éléments', $this->renderResultsCount(25, 10, 2));
    }

    public function testResultsCountUsesTheSingularForm(): void
    {
        self::assertSame('Affichage de 1 à 1 sur 1 élément', $this->renderResultsCount(1, 10, 1));
    }

    public function testTheLivePaginationDispatchesComponentActions(): void
    {
        $this->pushRequest();

        $crawler = $this->crawl(<<<'TWIG'
            {% import '@SyliusShadcnAdminUi/shared/helper/pagination.html.twig' as pagination %}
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
            {% import '@SyliusShadcnAdminUi/shared/helper/pagination.html.twig' as pagination %}
            {{ pagination.number_of_results_selector(paginator, [10, 25, 50], true) }}
            TWIG, ['paginator' => $this->createPaginator(25, 10, 1)]);

        $items = $crawler->filter('button[role="menuitem"][data-live-action-param="changeLimit"]');
        self::assertSame(['10', '25', '50'], $items->each(static fn ($item): ?string => $item->attr('data-live-limit-param')));
        self::assertStringContainsString('live#action', (string) $items->first()->attr('data-action'));
    }

    private function renderResultsCount(int $nbResults, int $maxPerPage, int $currentPage): string
    {
        return trim($this->render(<<<'TWIG'
            {% import '@SyliusShadcnAdminUi/shared/helper/pagination.html.twig' as pagination %}
            {{ pagination.results_count(paginator) }}
            TWIG, ['paginator' => $this->createPaginator($nbResults, $maxPerPage, $currentPage)]));
    }

    /** Pagerfanta generates the URLs of the pages from the current request, even when the live view does not use them. */
    private function pushRequest(): void
    {
        $request = Request::create('/');
        $request->attributes->set('_route', 'home');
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
