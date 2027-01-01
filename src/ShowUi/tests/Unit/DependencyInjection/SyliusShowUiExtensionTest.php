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

namespace Tests\Sylius\ShowUi\Unit\DependencyInjection;

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractExtensionTestCase;
use Sylius\ShowUi\Builder\ShowBuilder;
use Sylius\ShowUi\DefaultShow\DefaultShowProviderInterface;
use Sylius\ShowUi\DefaultShow\DoctrineDefaultShowProvider;
use Sylius\ShowUi\Model\ElementInterface;
use Sylius\ShowUi\Model\Field\TwigField;
use Sylius\ShowUi\Model\Layout\Template;
use Sylius\ShowUi\Symfony\DependencyInjection\Configuration;
use Sylius\ShowUi\Symfony\DependencyInjection\SyliusShowUiExtension;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;

/**
 * @internal
 */
final class SyliusShowUiExtensionTest extends AbstractExtensionTestCase
{
    public function testItRegistersServicesAndDefaultTemplates(): void
    {
        $this->load();

        $this->assertContainerBuilderHasService('sylius_show_ui.registry');
        $this->assertContainerBuilderHasService('sylius_show_ui.factory');
        $this->assertContainerBuilderHasService('sylius_show_ui.renderer');
        $this->assertContainerBuilderHasService('sylius_show_ui.field_guesser.doctrine');
        $this->assertContainerBuilderHasParameter('sylius_show_ui.templates', Configuration::getThemeTemplates('@SyliusShowUi/bootstrap'));
        $this->assertContainerBuilderHasParameter('sylius_show_ui.label_prefix', 'app.ui.');
    }

    public function testTheDefaultShowIsDisabledByDefault(): void
    {
        $this->load();

        $this->assertContainerBuilderNotHasService('sylius_show_ui.default_show_provider');
    }

    public function testTheDefaultShowCanBeEnabled(): void
    {
        $this->load(['default_show' => true]);

        $this->assertContainerBuilderHasService('sylius_show_ui.default_show_provider', DoctrineDefaultShowProvider::class);
        $this->assertContainerBuilderHasAlias(DefaultShowProviderInterface::class, 'sylius_show_ui.default_show_provider');
    }

    public function testTemplatesCanBeOverridden(): void
    {
        $this->load(['templates' => ['card' => 'app/card.html.twig', 'money' => 'app/money.html.twig'], 'label_prefix' => 'acme.ui.']);

        /** @var array<string, string> $templates */
        $templates = $this->container->getParameter('sylius_show_ui.templates');

        self::assertSame('app/card.html.twig', $templates['card']);
        self::assertSame('app/money.html.twig', $templates['money']);
        self::assertSame('@SyliusShowUi/bootstrap/field/string.html.twig', $templates['string']);
        $this->assertContainerBuilderHasParameter('sylius_show_ui.label_prefix', 'acme.ui.');
    }

    /**
     * Element types are strings returned by getType(): every built-in element needs a template, except the ones
     * rendering the template set with setTemplate().
     */
    public function testEveryBuiltInElementTypeHasATemplate(): void
    {
        $customTemplateTypes = [TwigField::class => 'twig', Template::class => 'template'];
        $files = glob(__DIR__ . '/../../../src/Model/{Field,Layout}/*.php', \GLOB_BRACE) ?: [];
        $classes = [ShowBuilder::class];

        foreach ($files as $file) {
            $classes[] = 'Sylius\ShowUi\Model\\' . basename(\dirname($file)) . '\\' . basename($file, '.php');
        }

        foreach ($classes as $class) {
            if (!class_exists($class) || !is_subclass_of($class, ElementInterface::class) || (new \ReflectionClass($class))->isAbstract()) {
                continue;
            }

            $type = $class::create('element')->getType();

            if (isset($customTemplateTypes[$class])) {
                self::assertSame($customTemplateTypes[$class], $type);
                self::assertArrayNotHasKey($type, Configuration::TEMPLATES);

                continue;
            }

            self::assertArrayHasKey($type, Configuration::TEMPLATES, sprintf('%s has no template for its type "%s".', $class, $type));
        }
    }

    public function testEveryThemeTemplateExists(): void
    {
        foreach (Configuration::BUILTIN_THEMES as $directory) {
            foreach (Configuration::getThemeTemplates($directory) as $template) {
                self::assertFileExists(str_replace('@SyliusShowUi', __DIR__ . '/../../../templates', $template));
            }
        }
    }

    public function testTheShadcnThemeIsTheDefaultWithShadcnAdminUi(): void
    {
        $this->container->setParameter('kernel.bundles', ['SyliusShadcnAdminUiBundle' => \stdClass::class]);
        $this->load();

        $this->assertContainerBuilderHasParameter('sylius_show_ui.templates', Configuration::getThemeTemplates('@SyliusShowUi/shadcn'));
    }

    public function testTheThemeCanBeChosen(): void
    {
        $this->container->setParameter('kernel.bundles', ['SyliusShadcnAdminUiBundle' => \stdClass::class]);
        $this->load(['theme' => 'bootstrap']);

        $this->assertContainerBuilderHasParameter('sylius_show_ui.templates', Configuration::getThemeTemplates('@SyliusShowUi/bootstrap'));
    }

    public function testAThemeCanBeRegistered(): void
    {
        $this->load(['themes' => ['acme' => '@AcmeAdmin/show/'], 'theme' => 'acme', 'templates' => ['card' => 'app/card.html.twig']]);

        /** @var array<string, string> $templates */
        $templates = $this->container->getParameter('sylius_show_ui.templates');

        self::assertSame('@AcmeAdmin/show/field/string.html.twig', $templates['string']);
        self::assertSame('@AcmeAdmin/show/integration/twig_hooks.html.twig', $templates['twig_hooks']);
        self::assertSame('app/card.html.twig', $templates['card']);
    }

    public function testAnUnknownThemeIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Unknown theme "acme" in "sylius_show_ui.theme", expected one of "bootstrap", "shadcn".');

        $this->load(['theme' => 'acme']);
    }

    public function testItRegistersTheTwigHookWhenTwigHooksIsInstalled(): void
    {
        $this->container->setParameter('kernel.bundles', ['SyliusTwigHooksBundle' => \stdClass::class]);
        $this->container->prependExtensionConfig('sylius_show_ui', ['twig_hooks' => ['priority' => 10]]);

        (new SyliusShowUiExtension())->prepend($this->container);

        self::assertSame([[
            'hooks' => [
                'sylius_admin.common.show.content' => [
                    'page_body' => [
                        'template' => '@SyliusShowUi/integration/twig_hooks/show.html.twig',
                        'priority' => 10,
                    ],
                ],
            ],
        ]], $this->container->getExtensionConfig('sylius_twig_hooks'));
    }

    public function testTheTwigHookCanBeDisabled(): void
    {
        $this->container->setParameter('kernel.bundles', ['SyliusTwigHooksBundle' => \stdClass::class]);
        $this->container->prependExtensionConfig('sylius_show_ui', ['twig_hooks' => false]);

        (new SyliusShowUiExtension())->prepend($this->container);

        self::assertSame([], $this->container->getExtensionConfig('sylius_twig_hooks'));
    }

    public function testNothingIsPrependedWithoutTwigHooks(): void
    {
        $this->container->setParameter('kernel.bundles', []);

        (new SyliusShowUiExtension())->prepend($this->container);

        self::assertSame([], $this->container->getExtensionConfig('sylius_twig_hooks'));
    }

    protected function getContainerExtensions(): array
    {
        return [new SyliusShowUiExtension()];
    }
}
