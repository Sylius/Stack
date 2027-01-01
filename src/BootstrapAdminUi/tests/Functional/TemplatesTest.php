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

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TemplatesTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    public function testIndexTemplate(): void
    {
        $this->client->request('GET', '/books');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('title', 'app.ui.books | Sylius');
        $this->assertSelectorTextContains('tr.item:first-child[data-test-resource-id]', 'The Shining');
        $this->assertSelectorTextContains('tr.item:last-child[data-test-resource-id]', 'Carrie');
        $this->assertSelectorExists('[data-test-documentation-link][href="https://example.com/docs/books"][target="_blank"]');

        // Test the translation domain on menu
        $this->assertAnySelectorTextSame('.nav-link-title', 'Dashboard'); // with "messages" domain
        $this->assertAnySelectorTextSame('.nav-link-title', 'Library'); // with "menu" domain

        $this->assertSelectorExists('#sidebar-menu [data-menu-search]');
    }

    public function testTheMenuItemsRenderTheirBadge(): void
    {
        $crawler = $this->client->request('GET', '/books');

        $this->assertResponseIsSuccessful();
        self::assertCount(2, $crawler->filter('.sidebar [data-test-menu-badge]'), 'A badge with the value 0 is not rendered.');
        $this->assertSelectorTextSame('.nav-link.dropdown-toggle > .badge.bg-primary.text-primary-fg', 'New');
        $this->assertSelectorTextSame('.dropdown-item > .badge.bg-orange.text-orange-fg', '3');
        $this->assertSelectorTextSame('.dropdown-item > [data-menu-search-label]', 'app.ui.books');
    }
}
