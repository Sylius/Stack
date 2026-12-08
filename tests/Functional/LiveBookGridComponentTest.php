<?php

declare(strict_types=1);

namespace MainTests\Sylius\Functional;

use App\Factory\BookFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class LiveBookGridComponentTest extends WebTestCase
{
    use InteractsWithLiveComponents;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->loginUser(UserFactory::new()->admin()->create());
    }

    public function testSortingTheOtherBooksOfTheAuthor(): void
    {
        $component = $this->createBookGrid();

        self::assertSame(['Carrie', 'It', 'Misery'], $this->titles($component->render()->crawler()));

        $component->call('changeSorting', ['sorting' => ['title' => 'desc']]);

        self::assertSame(['Misery', 'It', 'Carrie'], $this->titles($component->render()->crawler()));
    }

    public function testFilteringAndPaginatingTheOtherBooksOfTheAuthor(): void
    {
        $component = $this->createBookGrid();

        $component->call('changeLimit', ['limit' => 5]);
        $component->set('criteria.search.value', 'rr');
        $component->call('applyFilters');

        // The fixed author criteria still apply with the criteria of the filters form
        self::assertSame(['Carrie'], $this->titles($component->render()->crawler()));

        $component->call('resetFilters');

        self::assertSame(['Carrie', 'It', 'Misery'], $this->titles($component->render()->crawler()));
    }

    public function testTheRowActionsLinkToTheBooksDuringTheLiveReRenders(): void
    {
        $component = $this->createBookGrid();
        $component->call('changePage', ['page' => 1]);

        $links = $component->render()->crawler()->filter('[data-test-grid-table-body] a[href^="/admin/books/"]');
        self::assertCount(3, $links);
    }

    private function createBookGrid(): TestLiveComponent
    {
        $book = BookFactory::new()->withTitle('The Shining')->withAuthorName('Stephen King')->create();
        foreach (['Misery', 'Carrie', 'It'] as $title) {
            BookFactory::new()->withTitle($title)->withAuthorName('Stephen King')->create();
        }
        BookFactory::new()->withTitle('Carrion')->withAuthorName('Gary Paulsen')->create();

        return $this->createLiveComponent('live_book_grid', [
            'gridVariables' => ['bookId' => $book->getId()],
            'fixedCriteria' => ['author' => ['type' => 'equal', 'value' => 'Stephen King']],
            'sorting' => ['title' => 'asc'],
        ], $this->client);
    }

    /**
     * @return list<string>
     */
    private function titles(Crawler $crawler): array
    {
        return $crawler->filter('[data-test-grid-table-body] tr.item td:first-child')->each(static fn (Crawler $cell): string => trim($cell->text()));
    }
}
