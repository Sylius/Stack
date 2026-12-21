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
use Symfony\Contracts\Translation\LocaleAwareInterface;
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

    public function testItStillAcceptsTheFormerNameOfTheCustomTriggerButDeprecatesIt(): void
    {
        $crawler = null;
        $deprecations = $this->collectDeprecations(function () use (&$crawler): void {
            $crawler = $this->render(<<<'TWIG'
                {% import '@SyliusBootstrapAdminUi/shared/helper/dropdown.html.twig' as dropdown %}
                {{ dropdown.default({customTrigger: 'More', content: 'Items'}) }}
                TWIG);
        });

        self::assertInstanceOf(Crawler::class, $crawler);
        self::assertSame('More', trim($crawler->filter('.dropdown > [data-bs-toggle="dropdown"]')->text()));
        self::assertCount(1, $deprecations);
        self::assertStringStartsWith('Since sylius/bootstrap-admin-ui 0.17: The "customTrigger" param of the dropdown macros is deprecated, use "custom_trigger" instead.', $deprecations[0]);
    }

    public function testItDoesNotDeprecateTheCustomTrigger(): void
    {
        $deprecations = $this->collectDeprecations(fn () => $this->render(<<<'TWIG'
            {% import '@SyliusBootstrapAdminUi/shared/helper/dropdown.html.twig' as dropdown %}
            {{ dropdown.default({custom_trigger: 'More', content: 'Items'}) }}
            TWIG));

        self::assertSame([], $deprecations);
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

    public function testItRendersTheAriaAttributesOfTheListItemsAsStrings(): void
    {
        $crawler = $this->render(<<<'TWIG'
            {% import '@SyliusBootstrapAdminUi/shared/helper/dropdown.html.twig' as dropdown %}
            {{ dropdown.list({}, [{title: 'Documentation', url: 'https://docs.example.com', attr: {'aria-current': true}}]) }}
            TWIG);

        self::assertSame('true', $crawler->filter('a.dropdown-item[href="https://docs.example.com"]')->attr('aria-current'));
    }

    public function testItGivesTheListItemsTheirEnglishTitleAsTestAttribute(): void
    {
        /** @var LocaleAwareInterface $translator */
        $translator = self::getContainer()->get('translator');
        $locale = $translator->getLocale();
        $translator->setLocale('fr');

        try {
            $crawler = $this->render(<<<'TWIG'
                {% import '@SyliusBootstrapAdminUi/shared/helper/dropdown.html.twig' as dropdown %}
                {{ dropdown.list({}, [{title: 'app.ui.dashboard', url: '/dashboard', attr: {'data-test-user-dropdown-item': 'not_rendered'}}]) }}
                TWIG);
        } finally {
            $translator->setLocale($locale);
        }

        $link = $crawler->filter('a.dropdown-item[href="/dashboard"]');
        self::assertSame('Tableau de bord', trim($link->text()));
        self::assertSame('Dashboard', $link->attr('data-test-user-dropdown-item'));
    }

    public function testItRendersAListItemWhoseAttributesAreNull(): void
    {
        $crawler = $this->render(<<<'TWIG'
            {% import '@SyliusBootstrapAdminUi/shared/helper/dropdown.html.twig' as dropdown %}
            {{ dropdown.list({}, [{title: 'Documentation', url: 'https://docs.example.com', attr: null}]) }}
            TWIG);

        self::assertCount(1, $crawler->filter('a.dropdown-item[href="https://docs.example.com"]'));
    }

    /** @return list<string> */
    private function collectDeprecations(callable $callback): array
    {
        $deprecations = [];
        set_error_handler(static function (int $level, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, \E_USER_DEPRECATED);

        try {
            $callback();
        } finally {
            restore_error_handler();
        }

        return array_values(array_filter($deprecations, static fn (string $message): bool => str_contains($message, 'customTrigger')));
    }

    private function render(string $template): Crawler
    {
        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        return new Crawler($twig->createTemplate($template)->render());
    }
}
