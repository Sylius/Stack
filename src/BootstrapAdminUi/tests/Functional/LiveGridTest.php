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

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\KernelInterface;
use TestApplication\Sylius\BootstrapAdminUi\LiveGridKernel;

final class LiveGridTest extends WebTestCase
{
    public function testIndexPageIsRenderedWithTheLiveGridWhenEnabled(): void
    {
        $client = self::createClient(['live_grid' => true]);

        $client->request('GET', '/books');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller~="live"][data-live-name-value="sylius_admin_ui:grid"]');
        $this->assertSelectorTextContains('[data-live-name-value="sylius_admin_ui:grid"] tr.item:first-child[data-test-resource-id]', 'The Shining');
        $this->assertSelectorTextContains('[data-live-name-value="sylius_admin_ui:grid"] tr.item:last-child[data-test-resource-id]', 'Carrie');
        $this->assertSelectorCount(1, '[data-test-grid-table]');
    }

    public function testLiveGridIsRenderedAgainByTheLiveComponentController(): void
    {
        $client = self::createClient(['live_grid' => true]);
        $crawler = $client->request('GET', '/books');
        $props = $crawler->filter('[data-live-name-value="sylius_admin_ui:grid"]')->attr('data-live-props-value');

        $client->request(
            'POST',
            '/admin/_components/sylius_admin_ui:grid',
            ['data' => json_encode(['props' => json_decode((string) $props, true)])],
            server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html'],
        );

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('[data-live-name-value="sylius_admin_ui:grid"] tr.item:first-child[data-test-resource-id]', 'The Shining');
    }

    public function testLiveGridKeepsTheQueryParametersOfThePage(): void
    {
        $client = self::createClient(['live_grid' => true]);
        $crawler = $client->request('GET', '/books?edition=collector');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(1, '[data-live-name-value="sylius_admin_ui:grid"] tr.item');
        $this->assertSelectorTextContains('[data-live-name-value="sylius_admin_ui:grid"] tr.item', 'The Shining (collector)');

        $props = $crawler->filter('[data-live-name-value="sylius_admin_ui:grid"]')->attr('data-live-props-value');
        $client->request(
            'POST',
            '/admin/_components/sylius_admin_ui:grid',
            ['data' => json_encode(['props' => json_decode((string) $props, true)])],
            server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html'],
        );

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(1, '[data-live-name-value="sylius_admin_ui:grid"] tr.item');
        $this->assertSelectorTextContains('[data-live-name-value="sylius_admin_ui:grid"] tr.item', 'The Shining (collector)');
    }

    public function testOnlyTheLiveGridIsRenderedWhenAResourceOverridesTheDataTable(): void
    {
        $client = self::createClient(['live_grid' => true, 'hooks' => [
            'sylius_admin.book.index.content.grid' => [
                'data_table' => ['template' => '@SyliusBootstrapAdminUi/shared/crud/index/content/grid/data_table.html.twig'],
            ],
        ]]);

        $client->request('GET', '/books');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(1, '[data-test-grid-table]');
        $this->assertSelectorExists('[data-live-name-value="sylius_admin_ui:grid"] [data-test-grid-table]');
    }

    public function testNoDataBlockIsRenderedWithoutAnyItem(): void
    {
        $client = self::createClient(['live_grid' => true]);

        $client->request('GET', '/books?edition=without_books');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('[data-live-name-value="sylius_admin_ui:grid"]');
        $this->assertSelectorCount(1, '.empty');
    }

    public function testNoDataBlockCanBeDisabledForOneResource(): void
    {
        $client = self::createClient(['live_grid' => true, 'hooks' => [
            'sylius_admin.book.index.content.grid' => ['no_data_block' => ['enabled' => false]],
        ]]);

        $client->request('GET', '/books?edition=without_books');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('.empty');
    }

    public function testIndexPageOfOneResourceCanBeRenderedWithTheRegularGrid(): void
    {
        $client = self::createClient(['live_grid' => true, 'hooks' => [
            'sylius_admin.book.index.content' => [
                'grid' => [
                    'template' => '@SyliusBootstrapAdminUi/shared/crud/index/content/grid.html.twig',
                    'context' => ['live_grid' => false],
                ],
            ],
        ]]);

        $client->request('GET', '/books');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('[data-controller~="live"]');
        $this->assertSelectorTextContains('tr.item:first-child[data-test-resource-id]', 'The Shining');
        $this->assertSelectorCount(1, '[data-test-grid-table]');
    }

    public function testIndexPageIsRenderedWithTheRegularGridByDefault(): void
    {
        $client = self::createClient();

        $client->request('GET', '/books');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('[data-controller~="live"]');
        $this->assertSelectorTextContains('tr.item:first-child[data-test-resource-id]', 'The Shining');
        $this->assertSelectorCount(1, '[data-test-grid-table]');
    }

    protected static function createKernel(array $options = []): KernelInterface
    {
        if ($options['live_grid'] ?? false) {
            return new LiveGridKernel($options['environment'] ?? 'test', $options['debug'] ?? true, $options['hooks'] ?? []);
        }

        return parent::createKernel($options);
    }
}
