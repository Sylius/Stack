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

final class AccordionMacroTest extends KernelTestCase
{
    public function testItRendersTheAttributesOfTheToggleAndOfTheBody(): void
    {
        $crawler = $this->render(<<<'TWIG'
            {% from '@SyliusBootstrapAdminUi/shared/helper/accordion.html.twig' import accordion %}
            {{ accordion([{
                id: 'english',
                title: 'English',
                content: 'Name',
                attr: {class: 'fw-bold', 'data-test-locale': 'en_US'},
                body_attr: {class: 'row', 'data-test-body': ''},
            }]) }}
            TWIG);

        self::assertSame('accordion-button collapsed fw-bold', $crawler->filter('button')->attr('class'));
        self::assertSame('en_US', $crawler->filter('button.accordion-button')->attr('data-test-locale'));
        self::assertSame('accordion-body row', $crawler->filter('#english > div')->attr('class'));
        self::assertSame('', $crawler->filter('#english > div')->attr('data-test-body'));
    }

    public function testItRendersAPlainBodyByDefault(): void
    {
        $crawler = $this->render(<<<'TWIG'
            {% from '@SyliusBootstrapAdminUi/shared/helper/accordion.html.twig' import accordion %}
            {{ accordion([{id: 'english', title: 'English', content: 'Name'}]) }}
            TWIG);

        self::assertSame('accordion-body', $crawler->filter('#english > div')->attr('class'));
        self::assertSame('Name', trim($crawler->filter('#english > div')->text()));
    }

    public function testItRendersTheChevronOfTheToggle(): void
    {
        $crawler = $this->render(<<<'TWIG'
            {% from '@SyliusBootstrapAdminUi/shared/helper/accordion.html.twig' import accordion %}
            {{ accordion([{id: 'english', title: 'English', content: 'Name'}]) }}
            TWIG);

        self::assertCount(1, $crawler->filter('button.accordion-button > span.accordion-button-toggle:last-child > svg'));
    }

    public function testItRendersTheGivenId(): void
    {
        $crawler = $this->render(<<<'TWIG'
            {% from '@SyliusBootstrapAdminUi/shared/helper/accordion.html.twig' import accordion %}
            {{ accordion([{id: 'english', title: 'English', content: 'Name'}], false, true, false, 'translations') }}
            TWIG);

        self::assertCount(1, $crawler->filter('div#translations.accordion'));
        self::assertSame('#translations', $crawler->filter('#english')->attr('data-bs-parent'));
    }

    private function render(string $template): Crawler
    {
        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        return new Crawler($twig->createTemplate($template)->render());
    }
}
