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

final class DropdownTest extends KernelTestCase
{
    public function testItRendersTheCustomTrigger(): void
    {
        $crawler = $this->render(<<<'TWIG'
            {% import '@SyliusBootstrapAdminUi/shared/helper/dropdown.html.twig' as dropdown %}
            {{ dropdown.default({custom_trigger: 'More', content: 'Items'}) }}
            TWIG);

        self::assertSame('More', trim($crawler->filter('.dropdown > [data-bs-toggle="dropdown"]')->text()));
    }

    public function testItStillAcceptsTheFormerNameOfTheCustomTrigger(): void
    {
        $crawler = $this->render(<<<'TWIG'
            {% import '@SyliusBootstrapAdminUi/shared/helper/dropdown.html.twig' as dropdown %}
            {{ dropdown.default({customTrigger: 'More', content: 'Items'}) }}
            TWIG);

        self::assertSame('More', trim($crawler->filter('.dropdown > [data-bs-toggle="dropdown"]')->text()));
    }

    public function testItRendersTheAttributesOfTheListItems(): void
    {
        $crawler = $this->render(<<<'TWIG'
            {% import '@SyliusBootstrapAdminUi/shared/helper/dropdown.html.twig' as dropdown %}
            {{ dropdown.list({}, [
                {title: 'Documentation', url: 'https://docs.example.com', attr: {target: '_blank', rel: 'noopener', download: true, hidden: false, title: null, class: 'other', href: '/other'}},
            ]) }}
            TWIG);

        $link = $crawler->filter('a.dropdown-item[href="https://docs.example.com"]');
        self::assertSame('_blank', $link->attr('target'));
        self::assertSame('noopener', $link->attr('rel'));
        self::assertNotNull($link->attr('download'));
        self::assertNull($link->attr('hidden'));
        self::assertNull($link->attr('title'));
        self::assertStringNotContainsString('other', (string) $link->attr('class'));
    }

    public function testItRendersAListItemWhoseAttributesAreNull(): void
    {
        $crawler = $this->render(<<<'TWIG'
            {% import '@SyliusBootstrapAdminUi/shared/helper/dropdown.html.twig' as dropdown %}
            {{ dropdown.list({}, [{title: 'Documentation', url: 'https://docs.example.com', attr: null}]) }}
            TWIG);

        self::assertCount(1, $crawler->filter('a.dropdown-item[href="https://docs.example.com"]'));
    }

    private function render(string $template): Crawler
    {
        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        return new Crawler($twig->createTemplate($template)->render());
    }
}
