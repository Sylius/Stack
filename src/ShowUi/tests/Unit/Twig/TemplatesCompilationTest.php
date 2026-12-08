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

namespace Tests\Sylius\ShowUi\Unit\Twig;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\ShowUi\Twig\Extension\ShowExtension;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

/**
 * The templates only need the Show UI and translation Twig extensions, plus what their theme provides: no routing
 * (symfony/routing is optional) and no other bundle.
 *
 * @internal
 */
final class TemplatesCompilationTest extends TestCase
{
    private const TEMPLATES_DIR = __DIR__ . '/../../../templates';

    /**
     * Templates of optional integrations, compiled only when the integration is installed.
     */
    private const OPTIONAL_TEMPLATES = [
        'bootstrap/layout/hook.html.twig', // sylius/twig-hooks
        'shadcn/layout/hook.html.twig', // sylius/twig-hooks
    ];

    #[DataProvider('provideTemplates')]
    public function testTemplateCompilesWithoutRouting(string $template): void
    {
        $twig = new Environment(new FilesystemLoader(self::TEMPLATES_DIR));
        $twig->addExtension(new ShowExtension());
        $twig->addExtension(new TranslationExtension());
        // Provided by symfony/ux-icons, a dependency of the shadcn theme
        $twig->addFunction(new TwigFunction('ux_icon', static fn (): string => ''));

        $twig->compileSource($twig->getLoader()->getSourceContext($template));

        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideTemplates(): iterable
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::TEMPLATES_DIR, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            \assert($file instanceof \SplFileInfo);
            $template = substr($file->getPathname(), \strlen(self::TEMPLATES_DIR) + 1);

            if (!\in_array($template, self::OPTIONAL_TEMPLATES, true)) {
                yield $template => [$template];
            }
        }
    }
}
