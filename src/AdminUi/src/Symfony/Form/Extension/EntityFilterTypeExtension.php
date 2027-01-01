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

namespace Sylius\AdminUi\Symfony\Form\Extension;

use Sylius\Bundle\GridBundle\Form\Type\Filter\EntityFilterType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Renders the "entity" grid filters as a searchable Tom Select combobox (Symfony UX Autocomplete, options loaded with
 * the page, no Ajax) instead of a native select. A filter can still opt out with its "autocomplete" form option.
 *
 * Only registered with "sylius_admin_ui.entity_filter_autocomplete" enabled: symfony/ux-autocomplete provides the
 * "autocomplete" option.
 */
final class EntityFilterTypeExtension extends AbstractTypeExtension
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('autocomplete', true);
    }

    public static function getExtendedTypes(): iterable
    {
        return [EntityFilterType::class];
    }
}
