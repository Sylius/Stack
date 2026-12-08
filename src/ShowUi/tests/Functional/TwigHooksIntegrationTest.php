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

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Tests\Sylius\ShowUi\Functional\Application\Model\Book;
use Tests\Sylius\ShowUi\Functional\Application\Model\Status;
use Twig\Environment;

/**
 * @internal
 */
final class TwigHooksIntegrationTest extends KernelTestCase
{
    public function testTheShowIsRenderedInTheAdminShowContentHook(): void
    {
        $html = $this->render("{% hook 'sylius_admin.common.show.content' with { resource: book } %}", ['book' => $this->createBook()]);

        self::assertStringContainsString('<div class="page-body">', $html);
        self::assertStringContainsString('data-show="app_book"', $html);
    }

    public function testNothingIsRenderedForResourcesWithoutShow(): void
    {
        $html = $this->render("{% hook 'sylius_admin.common.show.content' with { resource: resource } %}", ['resource' => new \stdClass()]);

        self::assertStringNotContainsString('page-body', $html);
    }

    public function testTheShowNameCanBeConfiguredPerResource(): void
    {
        $html = $this->render(
            "{% hook ['sylius_admin.book.show.content', 'sylius_admin.common.show.content'] with { resource: book } %}",
            ['book' => $this->createBook()],
        );

        self::assertStringContainsString('data-show="app_book_compact"', $html);
    }

    public function testTheHookElementRendersHookables(): void
    {
        $html = $this->render('{{ sylius_show_ui(book) }}', ['book' => $this->createBook()]);

        self::assertStringContainsString('<p class="hookable-extra">Extra for Clean Code in extra</p>', $html);
    }

    private function createBook(): Book
    {
        return new Book('Clean Code', true, 464, Status::Published, new \DateTimeImmutable('2008-08-01'));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $template, array $context): string
    {
        $twig = self::getContainer()->get('twig');
        \assert($twig instanceof Environment);

        return $twig->createTemplate($template)->render($context);
    }
}
