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

namespace Sylius\ShowUi\Symfony\DependencyInjection\Compiler;

use Sylius\ShowUi\Exception\InvalidShowException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Collects the services tagged "sylius_show_ui.show" (automatically added by #[AsShow]) into the show registry.
 */
final class RegisterShowsPass implements CompilerPassInterface
{
    public const SHOW_TAG = 'sylius_show_ui.show';

    public const REGISTRY_ID = 'sylius_show_ui.registry';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(self::REGISTRY_ID)) {
            return;
        }

        $references = [];
        $shows = [];

        foreach ($container->findTaggedServiceIds(self::SHOW_TAG) as $id => $tags) {
            foreach ($tags as $tag) {
                if (!\is_array($tag)) {
                    continue;
                }

                $name = $tag['name'] ?? null;
                $name = \is_string($name) && '' !== $name ? $name : $id;
                $resourceClass = $tag['resource_class'] ?? null;

                if (!\is_string($resourceClass) || '' === $resourceClass) {
                    throw new InvalidShowException(sprintf('The "%s" tag of service "%s" requires a "resource_class" attribute.', self::SHOW_TAG, $id));
                }

                if (isset($references[$name])) {
                    throw new InvalidShowException(sprintf('Show "%s" is registered twice (services "%s" and "%s").', $name, (string) $references[$name], $id));
                }

                $references[$name] = new Reference($id);
                $shows[] = ['name' => $name, 'resource_class' => $resourceClass, 'priority' => \is_int($tag['priority'] ?? null) ? $tag['priority'] : 0];
            }
        }

        // Highest priority first; stable for equal priorities.
        usort($shows, static fn (array $a, array $b): int => $b['priority'] <=> $a['priority']);

        $container->getDefinition(self::REGISTRY_ID)
            ->setArgument('$shows', ServiceLocatorTagPass::register($container, $references))
            ->setArgument('$resourceClasses', array_column($shows, 'resource_class', 'name'))
        ;
    }
}
