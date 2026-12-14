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

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Security\Core\User\InMemoryUser;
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
            '/_components/sylius_admin_ui:grid',
            ['data' => json_encode(['props' => json_decode((string) $props, true)])],
            server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html'],
        );

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[data-live-name-value="sylius_admin_ui:grid"] table', 'Clean Code');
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
