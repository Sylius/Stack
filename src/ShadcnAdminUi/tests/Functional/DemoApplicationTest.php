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
use Symfony\Component\Security\Core\User\InMemoryUser;
use TestApplication\Sylius\ShadcnAdminUi\Entity\Book;

/**
 * Smoke-tests the demo application (tests/Application) served by docker-compose.
 *
 * @internal
 */
final class DemoApplicationTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();

        $application = new Application(self::$kernel);
        $application->setAutoExit(false);

        foreach ([['doctrine:schema:drop', '--force' => true], ['doctrine:schema:create'], ['app:load-books']] as $command) {
            $output = new BufferedOutput();
            self::assertSame(0, $application->run(new ArrayInput(['command' => array_shift($command)] + $command), $output), $output->fetch());
        }
    }

    public function testTheLoginPageRenders(): void
    {
        $this->client->request('GET', '/admin/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="_csrf_admin_security_token"]');
        self::assertStringContainsString('<script type="importmap"', (string) $this->client->getResponse()->getContent());
    }

    public function testTheColorThemesAreLoadedInOrderBeforeTheTailwindEntry(): void
    {
        $this->client->request('GET', '/admin/login');
        $stylesheets = $this->client->getCrawler()->filter('link[rel="stylesheet"]')->extract(['href']);

        self::assertCount(3, $stylesheets);
        self::assertMatchesRegularExpression('#/assets/@sylius/shadcn-admin-ui/styles/themes/zinc-[\w-]+\.css$#', $stylesheets[0]);
        self::assertMatchesRegularExpression('#/assets/@sylius/shadcn-admin-ui/styles/themes/blue-[\w-]+\.css$#', $stylesheets[1]);
        self::assertMatchesRegularExpression('#/assets/styles/admin-[\w-]+\.css$#', $stylesheets[2]);
    }

    public function testTheAdminPanelRequiresALogin(): void
    {
        $this->client->request('GET', '/admin/');

        self::assertResponseRedirects('/admin/login');
    }

    public function testTheDashboardRendersTheStatsOfTheDemo(): void
    {
        $this->logIn();
        $this->client->request('GET', '/admin/');
        $html = (string) $this->client->getResponse()->getContent();

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Livres au catalogue', $html);
        self::assertStringContainsString('Vue d&#039;ensemble de la bibliothèque', $html);
        self::assertStringContainsString('data-slot="card"', $html);
        self::assertStringContainsString('Démo Sylius Stack', $html);
    }

    public function testTheBookGridRendersFiltersAndBadges(): void
    {
        $this->logIn();
        $this->client->request('GET', '/admin/books');
        $html = (string) $this->client->getResponse()->getContent();

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Clean Code', $html);
        self::assertStringContainsString('data-controller="admin--grid-selection"', $html);
        self::assertStringContainsString('data-slot="badge"', $html);
        self::assertStringContainsString('Science-fiction', $html);
        self::assertSelectorExists('[data-slot="dropdown-menu-content"] [data-controller="admin--grid-row-menu"] [title]');
        self::assertSelectorExists('[data-test-documentation-link][href="https://example.com/docs/books"][target="_blank"]');
    }

    public function testTheBookShowPageRendersTheDetailsHook(): void
    {
        $this->logIn();
        $this->client->request('GET', '/admin/books/' . $this->findBookId('Dune'));
        $html = (string) $this->client->getResponse()->getContent();

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Frank Herbert', $html);
        self::assertStringContainsString('Paul Atréides', $html);
    }

    public function testABookCanBeCreated(): void
    {
        $this->logIn();
        $crawler = $this->client->request('GET', '/admin/books/new');
        self::assertResponseIsSuccessful();

        // The submit button lives in the page header, outside the <form> (form="..." attribute).
        $this->client->submit($crawler->filter('form[name="sylius_resource"]')->form(), [
            'sylius_resource[title]' => 'Ubik',
            'sylius_resource[authorName]' => 'Philip K. Dick',
            'sylius_resource[category]' => 'science-fiction',
        ]);

        self::assertResponseRedirects();
        self::assertNotNull($this->findBookId('Ubik'));
    }

    public function testAFormWithoutCsrfProtectionRenders(): void
    {
        $this->logIn();
        $this->client->request('GET', '/admin/books/new-without-csrf');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form input[name="sylius_resource[title]"]');
        self::assertSelectorNotExists('form input[name="sylius_resource[_token]"]');
    }

    public function testABookCanBeCreatedWithAFormWithoutCsrfProtection(): void
    {
        $this->logIn();
        $crawler = $this->client->request('GET', '/admin/books/new-without-csrf');
        self::assertResponseIsSuccessful();

        $this->client->submit($crawler->filter('form[name="sylius_resource"]')->form(), [
            'sylius_resource[title]' => 'Ubik',
            'sylius_resource[authorName]' => 'Philip K. Dick',
            'sylius_resource[category]' => 'science-fiction',
        ]);

        self::assertResponseRedirects();
        self::assertNotNull($this->findBookId('Ubik'));
    }

    public function testACustomPageRendersTheAdminLayoutFromTwigBlocks(): void
    {
        $this->logIn();
        $this->client->request('GET', '/admin/about');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-slot="admin-navbar"]');
        self::assertSelectorExists('[data-slot="admin-content"]');
        self::assertSelectorExists('[data-slot="sidebar"][data-variant="floating"]', 'The "sidebar.variant" option applies to the layout.');
        self::assertSelectorTextContains('title', 'À propos | ');
        self::assertSelectorTextSame('[data-test-page-title]', 'À propos');
        self::assertSelectorTextContains('[data-slot="breadcrumb"]', 'Tableau de bord');
        self::assertSelectorExists('[data-test-show-books][href="/admin/books"]');
        self::assertSelectorTextSame('[data-test-page-content] [data-test-about]', 'Une page personnalisée rendue sans aucune configuration de hook.');
    }

    public function testTheSidebarRendersTheMenuSearchAndItems(): void
    {
        $this->logIn();
        $this->client->request('GET', '/admin/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-slot="sidebar"] #admin-menu-search');
        self::assertSelectorExists('[data-slot="sidebar"] a[href="/admin/books"]');
    }

    public function testTheMenuItemsRenderTheirBadge(): void
    {
        $this->logIn();
        $crawler = $this->client->request('GET', '/admin/');

        self::assertResponseIsSuccessful();
        self::assertCount(2, $crawler->filter('[data-slot="sidebar"] [data-test-menu-badge]'), 'A badge with the value 0 is not rendered.');
        self::assertSelectorTextSame('button[data-slot="sidebar-menu-button"] > .text-primary[data-slot="badge"]', 'New');
        self::assertSelectorTextSame('a[href="/admin/books"] > .text-tone-orange[data-slot="badge"]', '3');
    }

    public function testABookWithAnEmptyTitleCanBeEdited(): void
    {
        $book = new Book();
        $book->setTitle('');
        $book->setAuthorName('Anonymous');
        $entityManager = self::getContainer()->get('doctrine.orm.entity_manager');
        $entityManager->persist($book);
        $entityManager->flush();

        $this->logIn();
        $this->client->request('GET', '/admin/books/' . $book->getId() . '/edit');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[data-slot="breadcrumb"]', (string) $book->getId());
        self::assertSelectorTextSame('[data-test-form-resource]', (string) $book->getId());
    }

    private function logIn(): void
    {
        $this->client->loginUser(new InMemoryUser('admin', 'admin', ['ROLE_ADMIN']));
    }

    private function findBookId(string $title): ?int
    {
        $book = self::getContainer()->get('doctrine.orm.entity_manager')->getRepository(Book::class)->findOneBy(['title' => $title]);

        return $book?->getId();
    }
}
