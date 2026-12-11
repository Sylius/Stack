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

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    /** Templates every theme must provide, relative to its directory. */
    public const TEMPLATES = [
        // Field envelope
        'field_row' => 'field/_row.html.twig',
        'empty' => 'field/_empty.html.twig',

        // Layouts
        'show' => 'show.html.twig',
        'card' => 'layout/card.html.twig',
        'column' => 'layout/column.html.twig',
        'datagrid' => 'layout/datagrid.html.twig',
        'details_table' => 'layout/details_table.html.twig',
        'hook' => 'layout/hook.html.twig',
        'section' => 'layout/section.html.twig',
        'side_nav' => 'layout/side_nav.html.twig',
        'side_nav_divider' => 'layout/side_nav_divider.html.twig',
        'tab' => 'layout/children.html.twig',
        'tabs' => 'layout/tabs.html.twig',

        // Integrations
        'twig_hooks' => 'integration/twig_hooks.html.twig',

        // Fields
        'association' => 'field/association.html.twig',
        'auto' => 'field/string.html.twig',
        'badge' => 'field/badge.html.twig',
        'boolean' => 'field/boolean.html.twig',
        'collection' => 'field/collection.html.twig',
        'datetime' => 'field/datetime.html.twig',
        'enum' => 'field/enum.html.twig',
        'file' => 'field/file.html.twig',
        'icon' => 'field/icon.html.twig',
        'image' => 'field/image.html.twig',
        'number' => 'field/number.html.twig',
        'progress' => 'field/progress.html.twig',
        'sensitive' => 'field/sensitive.html.twig',
        'status' => 'field/status.html.twig',
        'string' => 'field/string.html.twig',
        'url' => 'field/url.html.twig',
    ];

    /**
     * Themes shipped with the bundle: name => template directory.
     *
     * - bootstrap: Tabler markup of sylius/bootstrap-admin-ui;
     * - shadcn: Tailwind CSS markup of sylius/shadcn-admin-ui (palette, badge/dot components, admin--tabs controller).
     */
    public const BUILTIN_THEMES = [
        'bootstrap' => '@SyliusShowUi/bootstrap',
        'shadcn' => '@SyliusShowUi/shadcn',
    ];

    /** Default theme when "sylius_show_ui.theme" is not configured: the one matching the admin UI bundle installed. */
    public const DEFAULT_THEME = 'bootstrap';

    public const DEFAULT_THEMES_BY_BUNDLE = ['SyliusShadcnAdminUiBundle' => 'shadcn'];

    public const DEFAULT_TWIG_HOOK = 'sylius_admin.common.show.content';

    /**
     * @param string $directory template directory of the theme, e.g. "@SyliusShowUi/bootstrap"
     *
     * @return array<string, string> element type => template
     */
    public static function getThemeTemplates(string $directory): array
    {
        $directory = rtrim($directory, '/');

        return array_map(static fn (string $template): string => $directory . '/' . $template, self::TEMPLATES);
    }

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('sylius_show_ui');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
            ->scalarNode('label_prefix')
            ->info('Prefix of the translation keys looked up for elements without an explicit label. When the key is not translated, the humanized element name is used.')
            ->defaultValue('app.ui.')
            ->end()
            ->scalarNode('theme')
            ->info('Theme providing the default templates: "bootstrap" (sylius/bootstrap-admin-ui), "shadcn" (sylius/shadcn-admin-ui) or one of "themes". Defaults to "shadcn" when SyliusShadcnAdminUiBundle is enabled, "bootstrap" otherwise.')
            ->defaultNull()
            ->end()
            ->arrayNode('themes')
            ->info('Themes provided by other bundles or the application: name => template directory.')
            ->example(['acme' => '@AcmeAdmin/show'])
            ->useAttributeAsKey('name')
            ->scalarPrototype()->cannotBeEmpty()->end()
            ->end()
            ->end()
        ;

        $this->addTemplatesSection($rootNode);
        $this->addTwigHooksSection($rootNode);
        $this->addDefaultShowSection($rootNode);

        return $treeBuilder;
    }

    private function addTemplatesSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
            ->arrayNode('templates')
            ->info('Templates used to render each element type, merged with the ones of the theme.')
            ->example(['card' => 'show/layout/card.html.twig', 'money' => 'show/field/money.html.twig'])
            ->useAttributeAsKey('type')
            ->scalarPrototype()->cannotBeEmpty()->end()
            ->end()
            ->end()
        ;
    }

    private function addDefaultShowSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
            ->arrayNode('default_show')
            ->info('Generated show for Doctrine entities without show definition (#[AsShow]): their mapped properties, with guessed fields. Requires doctrine/doctrine-bundle.')
            ->canBeEnabled()
            ->end()
            ->end()
        ;
    }

    private function addTwigHooksSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
            ->arrayNode('twig_hooks')
            ->info('Sylius Twig Hooks integration: renders the show of the resource on Sylius Admin UI show pages.')
            ->canBeDisabled()
            ->children()
            ->scalarNode('hook')->defaultValue(self::DEFAULT_TWIG_HOOK)->cannotBeEmpty()->end()
            ->scalarNode('hookable')->defaultValue('page_body')->cannotBeEmpty()->end()
            ->integerNode('priority')->defaultValue(-50)->end()
            ->end()
            ->end()
            ->end()
        ;
    }
}
