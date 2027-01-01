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

namespace Tests\Sylius\ShowUi\Functional;

use Sylius\ShowUi\Factory\ShowFactoryInterface;
use Sylius\ShowUi\Model\CompositeElementInterface;
use Sylius\ShowUi\Model\Field\AssociationField;
use Sylius\ShowUi\Model\Field\BooleanField;
use Sylius\ShowUi\Model\Field\DateTimeField;
use Sylius\ShowUi\Model\Field\EnumField;
use Sylius\ShowUi\Model\Field\NumberField;
use Sylius\ShowUi\Model\Field\StringField;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;
use TestApplication\Sylius\ShowUi\Entity\Author;
use TestApplication\Sylius\ShowUi\Entity\Book;
use TestApplication\Sylius\ShowUi\Kernel;

/**
 * Smoke-tests the demo application (tests/Functional/.application).
 *
 * @internal
 */
final class DemoApplicationTest extends KernelTestCase
{
    public function testTheBookShowPageRenders(): void
    {
        $kernel = self::bootKernel();
        $response = $kernel->handle(Request::create('/'));
        $html = (string) $response->getContent();

        self::assertSame(200, $response->getStatusCode(), $html);
        self::assertStringContainsString('<h1 class="page-title">Dune</h1>', $html);
        self::assertMatchesRegularExpression('/list-group-item-action active"[^>]*>Dashboard</', $html);
        self::assertStringContainsString('status status-success', $html);
        self::assertStringContainsString('style="width: 85%"', $html);
        self::assertStringContainsString('<a href="https://example.com" target="_blank" rel="noopener noreferrer">https://example.com</a>', $html);
        self::assertStringContainsString('Frank Herbert', $html);
        self::assertStringContainsString('<td>Collector edition</td>', $html);
        self::assertStringContainsString('Resource title: Dune', $html);
        self::assertStringContainsString('<span class="badge bg-info-lt">Science fiction</span>', $html);
        self::assertStringContainsString('Published at', $html);
        self::assertStringNotContainsString('app.ui.', $html);
        self::assertStringContainsString('Category', $html);
        // fields of the "Texts, numbers & dates" item
        self::assertStringContainsString('Sur la planète désertique Arrakis, Paul Atréides découvre son destin.<br />', $html);
        self::assertStringContainsString('Sur la planète désertique Arra…', $html);
        self::assertStringContainsString('<span class="badge bg-success-lt">Yes</span>', $html);
        self::assertStringContainsString('<span class="badge bg-success-lt">1,234 copies in stock</span>', $html);
        self::assertStringContainsString('<i class="ti ti-book" aria-hidden="true"></i>', $html);
        self::assertStringContainsString('<path d="M12 2 2 7l10 5 10-5-10-5Z"/>', $html);
        self::assertStringContainsString('Rendered by a Twig hook', $html);
        self::assertStringContainsString('<a href="/shadcn/" class="btn">Shadcn</a>', $html);
    }

    public function testTheBookShowPageRendersWithTheShadcnTheme(): void
    {
        $kernel = self::bootKernel(['theme' => 'shadcn']);
        $response = $kernel->handle(Request::create('/shadcn/'));
        $html = (string) $response->getContent();

        self::assertSame(200, $response->getStatusCode(), $html);
        self::assertStringContainsString('<h1 class="text-2xl font-semibold tracking-tight">Dune</h1>', $html);
        self::assertStringContainsString('data-controller="admin--tabs"', $html);
        self::assertStringContainsString('<script type="importmap"', $html);
        self::assertStringContainsString('data-slot="badge"', $html);
        self::assertStringContainsString('1,234 copies in stock', $html);
        self::assertStringContainsString('data-slot="alert"', $html);
        self::assertStringContainsString('Resource title: Dune', $html);
        self::assertStringContainsString('<a href="/shadcn/" class="font-medium hover:underline">Collector edition</a>', $html);
        self::assertStringContainsString('<a href="/"', $html);
    }

    public function testTheBookPageLinksToItsAuthor(): void
    {
        $kernel = self::bootKernel();
        $html = (string) $kernel->handle(Request::create('/'))->getContent();

        self::assertStringContainsString('<a href="/authors/1">Frank Herbert</a>', $html);
    }

    public function testTheAuthorPageIsRenderedByTheDefaultShow(): void
    {
        $kernel = self::bootKernel();
        $response = $kernel->handle(Request::create('/authors/1'));
        $html = (string) $response->getContent();

        self::assertSame(200, $response->getStatusCode(), $html);
        self::assertStringContainsString('<h1 class="page-title">Frank Herbert</h1>', $html);
        self::assertStringContainsString('data-show="default:TestApplication\Sylius\ShowUi\Entity\Author"', $html);
        self::assertStringContainsString('<div class="card-body p-0 ">', $html);
        self::assertMatchesRegularExpression('#title="Name">Name</th>\s*<td>Frank Herbert</td>#', $html);
        self::assertStringContainsString("American science fiction author.<br />\nBest known for the Dune saga.", $html);
        self::assertStringContainsString('<time datetime="1920-10-08T00:00:00+00:00">1920-10-08</time>', $html);
        self::assertStringContainsString('title="Favorite category">Favorite category</th>', $html);
        self::assertStringContainsString('<span class="badge bg-danger-lt">No</span>', $html);
        // Identifiers and secrets are skipped.
        self::assertStringNotContainsString('title="Id"', $html);
        self::assertStringNotContainsString('Api token', $html);
        self::assertStringNotContainsString('do-not-display-me', $html);
        self::assertStringNotContainsString('app.ui.', $html);
        self::assertStringContainsString('<a href="/shadcn/authors/1" class="btn">Shadcn</a>', $html);
    }

    public function testTheAuthorPageIsRenderedByTheDefaultShowWithTheShadcnTheme(): void
    {
        $kernel = self::bootKernel(['theme' => 'shadcn']);
        $response = $kernel->handle(Request::create('/shadcn/authors/1'));
        $html = (string) $response->getContent();

        self::assertSame(200, $response->getStatusCode(), $html);
        self::assertStringContainsString('<h1 class="text-2xl font-semibold tracking-tight">Frank Herbert</h1>', $html);
        self::assertStringContainsString('data-show="default:TestApplication\Sylius\ShowUi\Entity\Author"', $html);
        self::assertStringContainsString('data-slot="card"', $html);
        self::assertStringContainsString('<td class="min-w-0 px-4 py-2.5 break-words">Frank Herbert</td>', $html);
        self::assertStringContainsString('data-slot="badge"', $html);
        self::assertStringNotContainsString('do-not-display-me', $html);
        self::assertStringNotContainsString('app.ui.', $html);
    }

    public function testTheDefaultShowListsTheGuessedFieldsOfTheEntity(): void
    {
        self::bootKernel();
        $factory = self::getContainer()->get(ShowFactoryInterface::class);
        \assert($factory instanceof ShowFactoryInterface);

        $properties = $factory->create(new Author())->find('general.properties');

        self::assertInstanceOf(CompositeElementInterface::class, $properties);
        self::assertSame(['name', 'biography', 'bornOn', 'favoriteCategory', 'active'], array_keys($properties->getAllChildren()));
        self::assertInstanceOf(StringField::class, $properties->getChild('biography'));
        self::assertTrue($properties->getChild('biography')?->getOption('multiline'));
        self::assertInstanceOf(DateTimeField::class, $properties->getChild('bornOn'));
        self::assertInstanceOf(EnumField::class, $properties->getChild('favoriteCategory'));
        self::assertInstanceOf(BooleanField::class, $properties->getChild('active'));
    }

    public function testDoctrineMappingIsUsedToGuessFields(): void
    {
        self::bootKernel();
        $factory = self::getContainer()->get(ShowFactoryInterface::class);
        \assert($factory instanceof ShowFactoryInterface);

        $show = $factory->create(new Book());
        $identity = 'dashboard.main.top_section.left.identity.';

        self::assertInstanceOf(NumberField::class, $show->find($identity . 'price'));
        self::assertInstanceOf(DateTimeField::class, $show->find($identity . 'publishedAt'));
        self::assertSame('Y-m-d', $show->find($identity . 'publishedAt')?->getOption('format'));
        self::assertInstanceOf(EnumField::class, $show->find('more.details_table.properties.category'));
        self::assertInstanceOf(AssociationField::class, $show->find('more.datagrid.properties_grid.author'));
    }

    /**
     * @param array{environment?: string, debug?: bool, theme?: string} $options
     */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new Kernel($options['environment'] ?? 'test', $options['debug'] ?? true, $options['theme'] ?? Kernel::DEFAULT_THEME);
    }
}
