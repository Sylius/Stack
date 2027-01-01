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

namespace Tests\Sylius\AdminUi\Integration\DependencyInjection;

use Matthias\SymfonyConfigTest\PhpUnit\ConfigurationTestCaseTrait;
use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractExtensionTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Sylius\AdminUi\Knp\Menu\MenuBuilder;
use Sylius\AdminUi\Knp\Menu\MenuBuilderInterface;
use Sylius\AdminUi\Symfony\DependencyInjection\Configuration;
use Sylius\AdminUi\Symfony\DependencyInjection\SyliusAdminUiExtension;
use Sylius\AdminUi\Twig\Extension\EnvironmentExtension;
use Sylius\AdminUi\TwigHooks\Hookable\Metadata\RoutingHookableMetadataFactory;
use Symfony\Component\DependencyInjection\Compiler\MergeExtensionConfigurationPass;
use Symfony\Component\DependencyInjection\Compiler\ValidateEnvPlaceholdersPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

final class SyliusAdminUiExtensionTest extends AbstractExtensionTestCase
{
    use ConfigurationTestCaseTrait;

    public function testItRegistersKnpMenuBuilder(): void
    {
        $this->load();

        $this->assertContainerBuilderHasService('sylius_admin_ui.knp.menu_builder', MenuBuilder::class);

        $this->assertContainerBuilderHasServiceDefinitionWithTag(
            'sylius_admin_ui.knp.menu_builder',
            'knp_menu.menu_builder',
            [
                'method' => 'createMenu',
                'alias' => 'sylius_admin_ui.menu.sidebar',
            ],
        )
        ;

        $this->assertContainerBuilderHasAlias(MenuBuilderInterface::class, 'sylius_admin_ui.knp.menu_builder');
    }

    public function testItRegistersTwigHooksFactoryHookableMetadata(): void
    {
        $this->load();

        $this->assertContainerBuilderHasService('sylius_admin_ui.twig_hooks.factory.hookable_metadata', RoutingHookableMetadataFactory::class);

        $this->assertContainerBuilderHasServiceDefinitionWithArgument(
            'sylius_admin_ui.twig_hooks.factory.hookable_metadata',
            0,
            new Reference('.inner'),
        );

        $this->assertContainerBuilderHasServiceDefinitionWithArgument(
            'sylius_admin_ui.twig_hooks.factory.hookable_metadata',
            1,
            '%sylius_admin_ui.routing%',
        );
    }

    public function testItRegistersRoutingParameter(): void
    {
        $this->load([
            'routing' => [
                'login_path' => '/login',
                'logout_path' => '/logout',
                'dashboard_path' => '/admin',
            ],
        ]);

        $this->assertContainerBuilderHasParameter('sylius_admin_ui.routing', [
            'login_path' => '/login',
            'logout_path' => '/logout',
            'dashboard_path' => '/admin',
        ]);
    }

    public function testItThrowsAnErrorWhenTryingToRegisterNonStringRoutingPath(): void
    {
        $this->assertConfigurationIsInvalid(
            [
                [
                    'routing' => [
                        'login_path' => false,
                    ],
                ],
            ],
            'Invalid configuration for path "sylius_admin_ui.routing": Path must be a string. "bool" given.',
        );
    }

    public function testTheEnvironmentIndicatorIsDisabledByDefault(): void
    {
        $this->load();

        $this->assertContainerBuilderHasServiceDefinitionWithTag('sylius_admin_ui.twig.extension.environment', 'twig.extension');
        $this->assertContainerBuilderHasServiceDefinitionWithArgument('sylius_admin_ui.twig.extension.environment', '$name', '%kernel.environment%');
        $this->assertContainerBuilderHasServiceDefinitionWithArgument('sylius_admin_ui.twig.extension.environment', '$environments', []);
    }

    public function testTheEnvironmentIndicatorGetsTheConfiguredEnvironments(): void
    {
        $this->load([
            'environment' => [
                'enabled' => true,
                'name' => 'staging',
                'environments' => [
                    'staging' => ['color' => '#2563eb'],
                ],
            ],
        ]);

        $this->assertContainerBuilderHasServiceDefinitionWithArgument('sylius_admin_ui.twig.extension.environment', '$name', 'staging');
        $this->assertContainerBuilderHasServiceDefinitionWithArgument('sylius_admin_ui.twig.extension.environment', '$environments', [
            'staging' => ['label' => null, 'color' => '#2563eb', 'foreground' => '#fff'],
        ]);
    }

    public function testTheEnvironmentIndicatorHasDefaultEnvironments(): void
    {
        $this->assertProcessedConfigurationEquals(
            [['environment' => ['enabled' => true]]],
            ['environment' => [
                'enabled' => true,
                'name' => '%kernel.environment%',
                'environments' => [
                    'dev' => ['label' => null, 'color' => 'oklch(55.3% 0.195 38.402)', 'foreground' => '#fff'],
                    'test' => ['label' => null, 'color' => 'oklch(54.1% 0.281 293.009)', 'foreground' => '#fff'],
                    'staging' => ['label' => null, 'color' => 'oklch(54.6% 0.245 262.881)', 'foreground' => '#fff'],
                    'preprod' => ['label' => null, 'color' => 'oklch(54.6% 0.245 262.881)', 'foreground' => '#fff'],
                ],
            ]],
            'environment',
        );
    }

    public function testConfiguredEnvironmentsReplaceTheDefaultOnes(): void
    {
        $this->assertProcessedConfigurationEquals(
            [
                ['environment' => ['environments' => ['dev' => ['color' => 'red']]]],
                ['environment' => ['environments' => ['qa' => ['label' => 'QA', 'color' => 'green', 'foreground' => '#000']]]],
            ],
            ['environment' => ['environments' => ['qa' => ['label' => 'QA', 'color' => 'green', 'foreground' => '#000']]]],
            'environment.environments',
        );
    }

    public function testItRefusesAColorThatCouldEscapeItsCssDeclaration(): void
    {
        $this->assertConfigurationIsInvalid(
            [['environment' => ['environments' => ['dev' => ['color' => 'red; background: url(x)']]]]],
            'Invalid CSS color "red; background: url(x)".',
        );
    }

    public function testItRefusesAColorLoadingAnImage(): void
    {
        $this->assertConfigurationIsInvalid(
            [['environment' => ['environments' => ['dev' => ['foreground' => 'url(x)', 'color' => 'red']]]]],
            'Invalid CSS color "url(x)".',
        );
    }

    public function testItRequiresAColorForEachEnvironment(): void
    {
        $this->assertConfigurationIsInvalid(
            [['environment' => ['environments' => ['dev' => ['label' => 'Dev']]]]],
            'The child config "color" under "sylius_admin_ui.environment.environments.dev" must be configured',
        );
    }

    #[DataProvider('colorOptions')]
    public function testItRefusesAnEmptyColor(string $option): void
    {
        $this->assertConfigurationIsInvalid(
            [['environment' => ['environments' => ['dev' => [$option => ''] + ['color' => 'red']]]]],
            sprintf('The "%s" of an environment cannot be empty.', $option),
        );
    }

    #[DataProvider('colorOptions')]
    public function testAColorFromAnEnvironmentVariableIsCheckedWhenRendered(string $option): void
    {
        self::assertSame('#2563eb', $this->renderWithEnvColor($option, '#2563eb')[$option] ?? null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('Invalid CSS %s for the environment "dev"', $option));

        $this->renderWithEnvColor($option, 'red; background: url(x)');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function colorOptions(): iterable
    {
        yield 'color' => ['color'];
        yield 'foreground' => ['foreground'];
    }

    /**
     * @return array<string, string>|null
     */
    private function renderWithEnvColor(string $option, string $value): ?array
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new SyliusAdminUiExtension());
        $container->loadFromExtension('sylius_admin_ui', ['environment' => [
            'enabled' => true,
            'environments' => ['dev' => [$option => '%env(APP_COLOR)%'] + ['color' => 'red']],
        ]]);

        // The passes of the container compilation that process the configuration, with its %env()% placeholders.
        (new MergeExtensionConfigurationPass())->process($container);
        (new ValidateEnvPlaceholdersPass())->process($container);

        $environments = $container->getDefinition('sylius_admin_ui.twig.extension.environment')->getArgument('$environments');

        $_ENV['APP_COLOR'] = $value;

        try {
            return (new EnvironmentExtension('dev', $container->resolveEnvPlaceholders($environments, true)))->getEnvironment();
        } finally {
            unset($_ENV['APP_COLOR']);
        }
    }

    protected function getContainerExtensions(): array
    {
        return [
            new SyliusAdminUiExtension(),
        ];
    }

    protected function getConfiguration(): Configuration
    {
        return new Configuration();
    }
}
