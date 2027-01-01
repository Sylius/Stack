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

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Security\Core\User\InMemoryUser;
use TestApplication\Sylius\ShadcnAdminUi\EnvironmentIndicatorKernel;

/**
 * EnvironmentIndicatorKernel enables "sylius_admin_ui.environment" and runs in the "test" environment.
 */
final class EnvironmentIndicatorTest extends WebTestCase
{
    private KernelBrowser $client;

    protected static function getKernelClass(): string
    {
        return EnvironmentIndicatorKernel::class;
    }

    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    public function testTheLoginPageShowsTheStripAndACenteredBadge(): void
    {
        $crawler = $this->client->request('GET', '/admin/login');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('style[data-test-environment-strip]'));
        self::assertStringContainsString('--sylius-environment: oklch(54.1% 0.281 293.009)', $crawler->filter('style[data-test-environment-strip]')->text());

        $badge = $crawler->filter('[data-test-environment-badge]');
        self::assertCount(1, $badge);
        self::assertStringContainsString('self-center', (string) $badge->attr('class'));
        // The test application runs in French.
        self::assertSame('Environnement : TEST', $badge->attr('title'));
        self::assertSame('TEST', trim($badge->filter('[aria-hidden="true"]')->last()->text()));
        self::assertStringContainsString('--sylius-environment: oklch(54.1% 0.281 293.009)', (string) $badge->attr('style'));
    }

    public function testTheNavbarShowsTheBadge(): void
    {
        $this->client->loginUser(new InMemoryUser('admin', 'admin', ['ROLE_ADMIN']));
        $crawler = $this->client->request('GET', '/admin/about');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('style[data-test-environment-strip]'));

        $badge = $crawler->filter('#navbar-menu [data-test-environment-badge]');
        self::assertCount(1, $badge);
        self::assertStringNotContainsString('self-center', (string) $badge->attr('class'));
    }
}
