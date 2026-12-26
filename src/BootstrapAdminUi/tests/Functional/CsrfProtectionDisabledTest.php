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
use Symfony\Component\DomCrawler\Crawler;
use TestApplication\Sylius\BootstrapAdminUi\CsrfProtectionDisabledKernel;
use TestApplication\Sylius\BootstrapAdminUi\Model\Article;
use Twig\Environment;

final class CsrfProtectionDisabledTest extends WebTestCase
{
    public function testTheLoginPageRendersWithoutCsrfToken(): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', '/admin/login');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('form[action="/admin/login_check"]'));
        self::assertCount(0, $crawler->filter('input[name="_csrf_admin_security_token"]'));
    }

    public function testTheDeleteModalRendersWithoutCsrfToken(): void
    {
        $crawler = $this->render('<twig:sylius_bootstrap_admin_ui:delete_modal id="1" path="/books/1" />');

        self::assertCount(1, $crawler->filter('form[action="/books/1"]'));
        self::assertCount(0, $crawler->filter('input[name="_csrf_token"]'));
    }

    public function testTheApplyTransitionActionRendersWithoutCsrfToken(): void
    {
        $crawler = $this->render(
            "{% include '@SyliusBootstrapAdminUi/shared/grid/action/apply_transition.html.twig' %}",
            [
                'data' => new Article(),
                'action' => ['name' => 'publish'],
                'options' => ['link' => ['url' => '/articles/1/publish']],
            ],
        );

        self::assertCount(1, $crawler->filter('form[action="/articles/1/publish"]'));
        self::assertCount(0, $crawler->filter('input[name="_token"]'));
    }

    protected static function getKernelClass(): string
    {
        return CsrfProtectionDisabledKernel::class;
    }

    /** @param array<string, mixed> $context */
    private function render(string $template, array $context = []): Crawler
    {
        $twig = self::getContainer()->get(Environment::class);
        self::assertInstanceOf(Environment::class, $twig);

        return new Crawler($twig->createTemplate($template)->render($context));
    }
}
