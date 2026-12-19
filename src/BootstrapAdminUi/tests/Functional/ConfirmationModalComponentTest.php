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

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

final class ConfirmationModalComponentTest extends KernelTestCase
{
    public function testItRendersTheTestAttributeOnTheModal(): void
    {
        $crawler = $this->renderComponent('<twig:sylius_bootstrap_admin_ui:confirmation_modal type="archive" />');

        self::assertCount(1, $crawler->filter('[data-test-modal]'));
        self::assertCount(1, $crawler->filter('.modal[data-test-modal="archive"]'));
    }

    private function renderComponent(string $template): Crawler
    {
        self::bootKernel();
        $twig = self::getContainer()->get(Environment::class);
        self::assertInstanceOf(Environment::class, $twig);

        return new Crawler($twig->createTemplate($template)->render());
    }
}
