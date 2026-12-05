<?php

declare(strict_types=1);

namespace MainTests\Sylius\Functional;

use App\Enum\BookCategory;
use App\Factory\BookFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class LibraryStatisticsTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();

        $user = UserFactory::new()
            ->admin()
            ->create()
        ;

        $this->client->loginUser($user);
    }

    public function testItRendersACustomPageWithTheAdminLayout(): void
    {
        BookFactory::new()->withCategory(BookCategory::HORROR)->many(2)->create();
        BookFactory::new()->withCategory(BookCategory::FANTASY)->create();

        $this->client->request('GET', '/admin/library/statistics');

        self::assertResponseIsSuccessful();

        // Admin chrome rendered by the layout hooks
        self::assertSelectorExists('aside#admin-sidebar');
        self::assertSelectorExists('header.navbar');
        self::assertSelectorExists('footer.footer');
        self::assertSelectorTextSame('#admin-sidebar .dropdown-item.active', 'Library statistics');

        // Page header filled from the Twig blocks
        self::assertSelectorTextContains('title', 'Library statistics | Sylius');
        self::assertSelectorTextSame('[data-test-page-title]', 'Library statistics');
        self::assertSelectorTextContains('.breadcrumb', 'Dashboard');
        self::assertSelectorTextContains('.breadcrumb', 'Library');
        self::assertSelectorTextContains('.breadcrumb-item.active', 'Library statistics');
        self::assertSelectorExists('.page-header [data-test-show-books][href="/admin/books"]');
        self::assertSelectorExists('.page-header [data-test-print-version][href="/admin/library/statistics/print"]');

        // Page content
        self::assertSelectorTextContains('[data-test-page-content] .card-title', 'Books in the library: 3');
        self::assertSelectorTextContains('[data-test-category="horror"]', '2');
        self::assertSelectorTextContains('[data-test-category="fantasy"]', '1');
    }

    public function testItRemovesTheLayoutZonesWithEmptyBlocks(): void
    {
        BookFactory::new()->withCategory(BookCategory::HORROR)->create();

        $this->client->request('GET', '/admin/library/statistics/print');

        self::assertResponseIsSuccessful();

        // Zones removed with empty blocks
        self::assertSelectorNotExists('#admin-sidebar');
        self::assertSelectorNotExists('header.navbar');
        self::assertSelectorNotExists('footer.footer');
        self::assertSelectorNotExists('.breadcrumb');

        // The page header and content are still rendered
        self::assertSelectorTextSame('[data-test-page-title]', 'Library statistics');
        self::assertSelectorExists('.page-header [data-test-print]');
        self::assertSelectorNotExists('[data-test-show-books]');
        self::assertSelectorTextContains('[data-test-page-content] .card-title', 'Books in the library: 1');
    }

    public function testItRendersTheFlashesOnACustomPage(): void
    {
        $this->client->request('GET', '/admin/library/statistics');
        $this->client->getRequest()->getSession()->getFlashBag()->add('success', 'Statistics refreshed');
        $this->client->getRequest()->getSession()->save();

        $this->client->request('GET', '/admin/library/statistics');

        self::assertSelectorTextContains('[data-test-sylius-flash-message]', 'Statistics refreshed');
    }
}
