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

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Security\Core\User\InMemoryUser;
use TestApplication\Sylius\ShadcnAdminUi\Entity\Book;
use TestApplication\Sylius\ShadcnAdminUi\LiveGridKernel;

final class LiveGridTest extends WebTestCase
{
    public function testIndexPageIsRenderedWithTheLiveGridWhenEnabled(): void
    {
        $client = $this->createLoggedInClient(['live_grid' => true]);

        $client->request('GET', '/admin/books');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-controller~="live"][data-live-name-value="sylius_admin_ui:grid"]');
        self::assertSelectorTextContains('[data-live-name-value="sylius_admin_ui:grid"] table', 'Clean Code');
        self::assertSelectorExists('[data-live-name-value="sylius_admin_ui:grid"] form[data-model="norender|*"]', 'The live grid renders its own filters.');
        self::assertSelectorCount(1, 'table');
    }

    public function testLiveGridIsRenderedAgainByTheLiveComponentController(): void
    {
        $client = $this->createLoggedInClient(['live_grid' => true]);
        $crawler = $client->request('GET', '/admin/books');
        $props = $crawler->filter('[data-live-name-value="sylius_admin_ui:grid"]')->attr('data-live-props-value');

        $client->request(
            'POST',
            '/admin/_components/sylius_admin_ui:grid',
            ['data' => json_encode(['props' => json_decode((string) $props, true)])],
            server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html'],
        );

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[data-live-name-value="sylius_admin_ui:grid"] table', 'Clean Code');
    }

    public function testLiveGridCannotBeRenderedAgainWithoutBeingLoggedIn(): void
    {
        $client = $this->createLoggedInClient(['live_grid' => true]);
        $crawler = $client->request('GET', '/admin/books');
        $props = $crawler->filter('[data-live-name-value="sylius_admin_ui:grid"]')->attr('data-live-props-value');
        $data = ['data' => json_encode(['props' => json_decode((string) $props, true)])];
        $server = ['HTTP_ACCEPT' => 'application/vnd.live-component+html'];

        $client->getCookieJar()->clear();
        $client->request('POST', '/admin/_components/sylius_admin_ui:grid', $data, server: $server);
        // The live component listener turns the redirections into empty responses, followed by the browser
        self::assertResponseHeaderSame('Location', 'http://localhost/admin/login');
        self::assertSame('', $client->getResponse()->getContent());

        $client->request('POST', '/_components/sylius_admin_ui:grid', $data, server: $server);
        self::assertResponseStatusCodeSame(404);
    }

    public function testLiveGridKeepsTheRouteAndQueryVariablesOfTheResourceControllerPages(): void
    {
        $client = $this->createLoggedInClient(['live_grid' => true]);

        $crawler = $client->request('GET', '/admin/authors/martin/books?author=ignored&back=here');

        self::assertResponseIsSuccessful();
        $props = json_decode((string) $crawler->filter('[data-live-name-value="sylius_admin_ui:grid"]')->attr('data-live-props-value'), true);
        self::assertSame('martin', $props['gridVariables']['author'] ?? null);
        self::assertSame('here', $props['gridVariables']['back'] ?? null);

        $client->request(
            'POST',
            '/admin/_components/sylius_admin_ui:grid',
            ['data' => json_encode(['props' => $props])],
            server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html'],
        );
        self::assertResponseIsSuccessful();
    }

    public function testLiveGridIgnoresTheInvalidUtf8QueryParameters(): void
    {
        $client = $this->createLoggedInClient(['live_grid' => true]);

        $client->request('GET', '/admin/books?foo=%FF');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-live-name-value="sylius_admin_ui:grid"]');

        $client->request('GET', '/admin/authors/martin/books?foo=%FF');
        self::assertResponseIsSuccessful();
    }

    public function testLiveGridKeepsTheQueryParametersOfThePage(): void
    {
        $client = $this->createLoggedInClient(['live_grid' => true]);

        $crawler = $client->request('GET', '/admin/books?edition=collector');

        self::assertResponseIsSuccessful();
        $props = json_decode((string) $crawler->filter('[data-live-name-value="sylius_admin_ui:grid"]')->attr('data-live-props-value'), true);
        self::assertSame(['edition' => 'collector'], $props['queryParameters']);
    }

    public function testSortingOfThePageDoesNotApplyAnymoreOnceTheLiveGridResetsIt(): void
    {
        $client = $this->createLoggedInClient(['live_grid' => true]);
        $firstRow = '[data-live-name-value="sylius_admin_ui:grid"] tbody tr:first-child';

        $defaultFirstRow = $client->request('GET', '/admin/books')->filter($firstRow)->text();
        $crawler = $client->request('GET', '/admin/books?sorting[title]=desc');
        self::assertNotSame($defaultFirstRow, $crawler->filter($firstRow)->text());

        $props = $crawler->filter('[data-live-name-value="sylius_admin_ui:grid"]')->attr('data-live-props-value');
        $crawler = $client->request(
            'POST',
            '/admin/_components/sylius_admin_ui:grid/changeSorting',
            ['data' => json_encode(['props' => json_decode((string) $props, true), 'args' => ['sorting' => null]])],
            server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html'],
        );

        self::assertResponseIsSuccessful();
        self::assertSame($defaultFirstRow, $crawler->filter($firstRow)->text());
    }

    public function testOnlyTheLiveGridIsRenderedWhenAResourceOverridesTheDataTable(): void
    {
        $client = $this->createLoggedInClient(['live_grid' => true, 'hooks' => [
            'sylius_admin.book.index.content.grid' => [
                'data_table' => ['template' => '@SyliusShadcnAdminUi/shared/crud/index/content/grid/data_table.html.twig'],
            ],
        ]]);

        $client->request('GET', '/admin/books');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'table');
        self::assertSelectorExists('[data-live-name-value="sylius_admin_ui:grid"] table');
    }

    public function testFiltersAndNoDataBlockAreRenderedWithoutAnyItem(): void
    {
        $client = $this->createLoggedInClient(['live_grid' => true]);
        $this->removeBooks();

        $client->request('GET', '/admin/books');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('[data-live-name-value="sylius_admin_ui:grid"]');
        self::assertSelectorExists('form [name="criteria[search][value]"]');
        self::assertSelectorCount(1, '[data-slot="empty"]');
    }

    public function testNoDataBlockCanBeDisabledForOneResource(): void
    {
        $client = $this->createLoggedInClient(['live_grid' => true, 'hooks' => [
            'sylius_admin.book.index.content.grid' => ['no_data_block' => ['enabled' => false]],
        ]]);
        $this->removeBooks();

        $client->request('GET', '/admin/books');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('[data-slot="empty"]');
    }

    public function testLiveGridRendersItsFiltersWhenNoItemMatchesTheCriteria(): void
    {
        $client = $this->createLoggedInClient(['live_grid' => true]);

        $client->request('GET', '/admin/books?criteria[search][value]=not_a_book');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-live-name-value="sylius_admin_ui:grid"] form [name="criteria[search][value]"]');
        self::assertSelectorCount(1, '[data-slot="empty"]');
    }

    public function testIndexPageOfOneResourceCanBeRenderedWithTheRegularGrid(): void
    {
        $client = $this->createLoggedInClient(['live_grid' => true, 'hooks' => [
            'sylius_admin.book.index.content' => [
                'grid' => [
                    'template' => '@SyliusShadcnAdminUi/shared/crud/index/content/grid.html.twig',
                    'context' => ['live_grid' => false],
                ],
            ],
        ]]);

        $client->request('GET', '/admin/books');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('[data-controller~="live"]');
        self::assertSelectorTextContains('table', 'Clean Code');
        self::assertSelectorCount(1, 'table');
    }

    public function testIndexPageIsRenderedWithTheRegularGridByDefault(): void
    {
        $client = $this->createLoggedInClient();

        $client->request('GET', '/admin/books');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('[data-controller~="live"]');
        self::assertSelectorTextContains('table', 'Clean Code');
        self::assertSelectorCount(1, 'table');
    }

    protected static function createKernel(array $options = []): KernelInterface
    {
        if ($options['live_grid'] ?? false) {
            return new LiveGridKernel($options['environment'] ?? 'test', $options['debug'] ?? true, $options['hooks'] ?? []);
        }

        return parent::createKernel($options);
    }

    private function removeBooks(): void
    {
        self::getContainer()->get(EntityManagerInterface::class)->createQueryBuilder()->delete(Book::class, 'book')->getQuery()->execute();
    }

    /** @param array<string, mixed> $options */
    private function createLoggedInClient(array $options = []): KernelBrowser
    {
        $client = self::createClient($options);

        $application = new Application(self::$kernel);
        $application->setAutoExit(false);

        foreach ([['doctrine:schema:drop', '--force' => true], ['doctrine:schema:create'], ['app:load-books']] as $command) {
            $output = new BufferedOutput();
            self::assertSame(0, $application->run(new ArrayInput(['command' => array_shift($command)] + $command), $output), $output->fetch());
        }

        $client->loginUser(new InMemoryUser('admin', 'admin', ['ROLE_ADMIN']));

        return $client;
    }
}
