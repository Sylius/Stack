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

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Tests\Sylius\ShowUi\Functional\Application\Model\Author;
use Twig\Environment;

/**
 * @internal
 */
final class KitchenSinkTest extends KernelTestCase
{
    public function testEveryElementTypeRenders(): void
    {
        $twig = self::getContainer()->get('twig');
        \assert($twig instanceof Environment);

        $author = new Author(3, 'Jane', [
            (object) ['title' => 'First book'],
            (object) ['title' => 'Second book'],
        ]);

        $html = $twig->createTemplate('{{ sylius_show_ui(author, "kitchen_sink") }}')->render(['author' => $author]);

        // side nav: the divider is not the active item
        self::assertStringContainsString('<div class="hr-text my-3">Divider</div>', $html);
        self::assertMatchesRegularExpression('/list-group-item-action active"[^>]*>General</', $html);
        // datagrid
        self::assertStringContainsString('<div class="datagrid-title">Name</div>', $html);
        self::assertStringContainsString('Jan…', $html);
        self::assertStringContainsString('#3.00', $html);
        self::assertStringContainsString('<span class="badge bg-success text-success-fg badge-pill">Jane</span>', $html);
        self::assertStringContainsString('status-dot status-dot-animated', $html);
        self::assertStringContainsString('style="width: 75%"', $html);
        self::assertStringContainsString('<i class="Jane" aria-hidden="true"></i>', $html);
        self::assertStringContainsString('<a href="Jane" target="_blank" rel="noopener noreferrer">Jane</a>', $html);
        self::assertStringContainsString('btn btn-sm', $html);
        self::assertStringContainsString('--sylius-show-ui-blur: 3px;', $html);
        self::assertStringContainsString('<strong class="custom-field">JANE</strong>', $html);
        self::assertStringNotContainsString('Missing', $html);
        // collection & associations
        self::assertStringContainsString('<th>Book title</th>', $html);
        self::assertStringContainsString('<td>Second book</td>', $html);
        self::assertStringContainsString('<span class="badge bg-primary-lt me-1">First book</span>', $html);
        self::assertStringContainsString('<li>Second book</li>', $html);
        // template
        self::assertStringContainsString('<p class="custom-template">Hello Jane (custom_template)</p>', $html);
    }

    #[DataProvider('provideUnsafeUrls')]
    public function testUnsafeUrlsAreNotLinked(string $url): void
    {
        $twig = self::getContainer()->get('twig');
        \assert($twig instanceof Environment);

        $html = $twig->createTemplate('{{ sylius_show_ui(author, "kitchen_sink") }}')->render(['author' => new Author(1, $url)]);

        self::assertDoesNotMatchRegularExpression('/(href|src)="[^"]*script/i', $html);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideUnsafeUrls(): iterable
    {
        yield 'javascript' => ['javascript:alert(1)'];
        yield 'javascript with a tab' => ["java\tscript:alert(1)"];
        yield 'javascript with a line feed' => ["java\nscript:alert(1)"];
    }

    public function testSafeUrlsAreLinked(): void
    {
        $twig = self::getContainer()->get('twig');
        \assert($twig instanceof Environment);

        $html = $twig->createTemplate('{{ sylius_show_ui(author, "kitchen_sink") }}')->render(['author' => new Author(1, 'https://example.com/a.png')]);

        self::assertStringContainsString('<a href="https://example.com/a.png" target="_blank" rel="noopener noreferrer">', $html);
        self::assertStringContainsString('<img src="https://example.com/a.png"', $html);
    }

    public function testInlineSvgIconsAreSanitized(): void
    {
        $twig = self::getContainer()->get('twig');
        \assert($twig instanceof Environment);

        $svg = '<svg viewBox="0 0 24 24" onload="alert(1)"><script>alert(2)</script><path d="M0 0"/></svg>';
        $html = $twig->createTemplate('{{ sylius_show_ui(author, "kitchen_sink") }}')->render(['author' => new Author(1, $svg)]);

        self::assertStringContainsString('<svg viewBox="0 0 24 24"><path d="M0 0"/></svg>', $html);
        self::assertStringNotContainsString('onload="', $html);
        self::assertStringNotContainsString('<script', $html);
    }
}
