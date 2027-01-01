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

use Sylius\Bundle\GridBundle\Form\Type\Filter\EntityFilterType;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

final class SyliusAdminUiExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new PhpFileLoader(
            $container,
            new FileLocator(dirname(__DIR__, 3) . '/config'),
        );

        $loader->load('services.php');

        $configuration = $this->getConfiguration([], $container);
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('sylius_admin_ui.routing', $config['routing']);

        if ($config['entity_filter_autocomplete']['enabled']) {
            $this->checkEntityFilterAutocompleteRequirements($container);
            $loader->load('integration/entity_filter_autocomplete.php');
        }
    }

    private function checkEntityFilterAutocompleteRequirements(ContainerBuilder $container): void
    {
        if (!class_exists(EntityFilterType::class)) {
            throw new \LogicException('The "sylius_admin_ui.entity_filter_autocomplete" option requires sylius/grid-bundle: install it with "composer require sylius/grid-bundle".');
        }

        /** @var array<string, class-string> $bundles */
        $bundles = $container->hasParameter('kernel.bundles') ? $container->getParameter('kernel.bundles') : [];

        if (!isset($bundles['AutocompleteBundle'])) {
            throw new \LogicException('The "sylius_admin_ui.entity_filter_autocomplete" option requires symfony/ux-autocomplete: install it with "composer require symfony/ux-autocomplete" and enable its AutocompleteBundle.');
        }
    }
}
