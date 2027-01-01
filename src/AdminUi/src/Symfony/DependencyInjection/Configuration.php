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

namespace Sylius\AdminUi\Symfony\DependencyInjection;

use Sylius\AdminUi\Twig\Extension\EnvironmentExtension;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\NodeBuilder;
use Symfony\Component\Config\Definition\Builder\ScalarNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('sylius_admin_ui');

        $rootNode = $treeBuilder->getRootNode();

        $this->addRoutingConfiguration($rootNode);
        $this->addEnvironmentConfiguration($rootNode);

        return $treeBuilder;
    }

    private function addRoutingConfiguration(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('routing')
                ->setDeprecated('sylius/admin-ui', '0.9', 'This configuration is not used anymore, use the Admin Ui routes instead.')
                    ->useAttributeAsKey('name')
                        ->validate()
                            ->always(static function ($values): array {
                                foreach ($values as $path) {
                                    if (!is_string($path)) {
                                        throw new \InvalidArgumentException(sprintf('Path must be a string. "%s" given.', get_debug_type($path)));
                                    }
                                }

                                return $values;
                            })
                        ->end()
                    ->scalarPrototype()->end()
                ->end()
            ->end()
        ;
    }

    private function addEnvironmentConfiguration(ArrayNodeDefinition $rootNode): void
    {
        $environment = $rootNode
            ->children()
                ->arrayNode('environment')
                    ->info('Colored strip on top of every admin page, and badge in the navbar and on the login page.')
                    ->addDefaultsIfNotSet()
        ;

        $options = $environment->children();
        $options->booleanNode('enabled')->defaultFalse();
        $options->scalarNode('name')
            ->info('Current environment, e.g. "%env(default:kernel.environment:APP_STAGE)%".')
            ->defaultValue('%kernel.environment%')
        ;

        $prototype = $options->arrayNode('environments')
            ->info('Environments that show the indicator. Any other one (e.g. "prod") shows nothing.')
            ->useAttributeAsKey('name')
            ->performNoDeepMerging()
            ->defaultValue([
                'dev' => ['label' => null, 'color' => 'oklch(55.3% 0.195 38.402)', 'foreground' => '#fff'],
                'test' => ['label' => null, 'color' => 'oklch(54.1% 0.281 293.009)', 'foreground' => '#fff'],
                'staging' => ['label' => null, 'color' => 'oklch(54.6% 0.245 262.881)', 'foreground' => '#fff'],
                'preprod' => ['label' => null, 'color' => 'oklch(54.6% 0.245 262.881)', 'foreground' => '#fff'],
            ])
            ->arrayPrototype()
        ;

        // Not cannotBeEmpty() on the colors: Symfony refuses %env()% placeholders on a validated node that cannot be empty.
        foreach (['color', 'foreground'] as $option) {
            $prototype->validate()
                ->ifTrue(static fn (array $values): bool => \in_array($values[$option], [null, ''], true))
                ->thenInvalid(sprintf('The "%s" of an environment cannot be empty.', $option))
            ;
        }

        $environments = $prototype->children();
        $environments->scalarNode('label')->defaultNull()->info('Defaults to the upper-cased environment name.');
        $this->addColor($environments, 'color')->isRequired()->info('Hex, named color, rgb(), hsl(), oklch()... or var().');
        $this->addColor($environments, 'foreground')->defaultValue('#fff')->info('Text color on top of "color".');
    }

    /**
     * A CSS color, matching EnvironmentExtension::COLOR_PATTERN.
     */
    private function addColor(NodeBuilder $node, string $name): ScalarNodeDefinition
    {
        $color = $node->scalarNode($name);
        // An %env()% placeholder is validated with an empty string: EnvironmentExtension checks its real value when rendered.
        $color->validate()
            ->ifTrue(static fn (mixed $value): bool => \is_string($value) && '' !== $value && 1 !== preg_match(EnvironmentExtension::COLOR_PATTERN, $value))
            ->thenInvalid('Invalid CSS color %s.')
        ;

        return $color;
    }
}
