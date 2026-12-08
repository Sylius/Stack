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

namespace Tests\Sylius\AdminUi\Unit\Symfony\Form\Extension;

use PHPUnit\Framework\TestCase;
use Sylius\AdminUi\Symfony\Form\Extension\EntityFilterTypeExtension;
use Sylius\Bundle\GridBundle\Form\Type\Filter\EntityFilterType;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class EntityFilterTypeExtensionTest extends TestCase
{
    public function testItExtendsTheEntityFilterType(): void
    {
        self::assertSame([EntityFilterType::class], [...EntityFilterTypeExtension::getExtendedTypes()]);
    }

    public function testTheFiltersAreAutocompletesByDefault(): void
    {
        $resolver = new OptionsResolver();
        (new EntityFilterTypeExtension())->configureOptions($resolver);

        self::assertTrue($resolver->resolve()['autocomplete']);
    }

    public function testAFilterCanOptOut(): void
    {
        $resolver = new OptionsResolver();
        (new EntityFilterTypeExtension())->configureOptions($resolver);

        self::assertFalse($resolver->resolve(['autocomplete' => false])['autocomplete']);
    }
}
