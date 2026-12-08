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

namespace Sylius\ShowUi\Symfony\DependencyInjection;

use Doctrine\Persistence\ManagerRegistry;
use Sylius\ShowUi\Attribute\AsShow;
use Sylius\ShowUi\Guesser\FieldGuesserInterface;
use Sylius\ShowUi\Symfony\DependencyInjection\Compiler\RegisterShowsPass;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

final class SyliusShowUiExtension extends Extension implements PrependExtensionInterface
{
    public const FIELD_GUESSER_TAG = 'sylius_show_ui.field_guesser';

    public function load(array $configs, ContainerBuilder $container): void
    {
        /** @var array{label_prefix: string, theme: ?string, themes: array<string, string>, templates: array<string, string>, default_show: array{enabled: bool}} $config */
        $config = $this->processConfiguration(new Configuration(), $configs);

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../../../config'));
        $loader->load('services.php');

        if (interface_exists(ManagerRegistry::class)) {
            $loader->load('integration/doctrine.php');
        }

        if ($config['default_show']['enabled']) {
            if (!interface_exists(ManagerRegistry::class)) {
                throw new InvalidConfigurationException('"sylius_show_ui.default_show" lists the properties of Doctrine entities: install doctrine/doctrine-bundle (composer require doctrine/doctrine-bundle) or disable it.');
            }

            $loader->load('integration/default_show.php');
        }

        $container->setParameter('sylius_show_ui.templates', array_merge(Configuration::getThemeTemplates($this->getThemeDirectory($config, $container)), $config['templates']));
        $container->setParameter('sylius_show_ui.label_prefix', $config['label_prefix']);

        $container->registerForAutoconfiguration(FieldGuesserInterface::class)->addTag(self::FIELD_GUESSER_TAG);

        $container->registerAttributeForAutoconfiguration(
            AsShow::class,
            static function (ChildDefinition $definition, AsShow $attribute): void {
                $tag = [
                    'resource_class' => $attribute->resourceClass,
                    'priority' => $attribute->priority,
                ];

                // A null tag attribute breaks the XML container dump in debug mode.
                if (null !== $attribute->name) {
                    $tag['name'] = $attribute->name;
                }

                $definition->addTag(RegisterShowsPass::SHOW_TAG, $tag);
            },
        );
    }

    public function prepend(ContainerBuilder $container): void
    {
        if (!$this->isBundleEnabled($container, 'SyliusTwigHooksBundle')) {
            return;
        }

        /** @var array{twig_hooks: array{enabled: bool, hook: string, hookable: string, priority: int}} $config */
        $config = $this->processConfiguration(new Configuration(), $container->getExtensionConfig($this->getAlias()));
        $twigHooks = $config['twig_hooks'];

        if (!$twigHooks['enabled']) {
            return;
        }

        $container->prependExtensionConfig('sylius_twig_hooks', [
            'hooks' => [
                $twigHooks['hook'] => [
                    $twigHooks['hookable'] => [
                        'template' => '@SyliusShowUi/integration/twig_hooks/show.html.twig',
                        'priority' => $twigHooks['priority'],
                    ],
                ],
            ],
        ]);
    }

    /**
     * Resolved here rather than in the configuration tree: the default theme depends on the enabled bundles, and
     * themes may be registered by bundles prepending their configuration after this bundle processed its own.
     *
     * @param array{theme: ?string, themes: array<string, string>} $config
     */
    private function getThemeDirectory(array $config, ContainerBuilder $container): string
    {
        $themes = array_merge(Configuration::BUILTIN_THEMES, $config['themes']);
        $theme = $config['theme'] ?? $this->getDefaultTheme($container);

        return $themes[$theme] ?? throw new InvalidConfigurationException(sprintf('Unknown theme "%s" in "sylius_show_ui.theme", expected one of "%s". Register it in "sylius_show_ui.themes".', $theme, implode('", "', array_keys($themes))));
    }

    private function getDefaultTheme(ContainerBuilder $container): string
    {
        foreach (Configuration::DEFAULT_THEMES_BY_BUNDLE as $bundle => $theme) {
            if ($this->isBundleEnabled($container, $bundle)) {
                return $theme;
            }
        }

        return Configuration::DEFAULT_THEME;
    }

    private function isBundleEnabled(ContainerBuilder $container, string $bundle): bool
    {
        $bundles = $container->hasParameter('kernel.bundles') ? $container->getParameter('kernel.bundles') : [];

        return \is_array($bundles) && isset($bundles[$bundle]);
    }
}
