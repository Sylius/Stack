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
use TestApplication\Sylius\BootstrapAdminUi\EnvironmentIndicatorKernel;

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

        $badge = $crawler->filter('.text-center > [data-test-environment-badge]');
        self::assertCount(1, $badge);
        self::assertSame('TEST', trim($badge->filter('[aria-hidden="true"]')->last()->text()));
        self::assertStringContainsString('--sylius-environment: oklch(54.1% 0.281 293.009)', (string) $badge->attr('style'));
    }

    public function testTheNavbarShowsTheBadge(): void
    {
        $crawler = $this->client->request('GET', '/admin/');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('style[data-test-environment-strip]'));
        self::assertCount(1, $crawler->filter('#navbar-menu [data-test-environment-badge]'));
        self::assertCount(0, $crawler->filter('.text-center > [data-test-environment-badge]'));
    }
}
