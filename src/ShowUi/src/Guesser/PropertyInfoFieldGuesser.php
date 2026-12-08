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

namespace Sylius\ShowUi\Guesser;

use Sylius\ShowUi\Model\Field\AssociationField;
use Sylius\ShowUi\Model\Field\BooleanField;
use Sylius\ShowUi\Model\Field\DateTimeField;
use Sylius\ShowUi\Model\Field\EnumField;
use Sylius\ShowUi\Model\Field\NumberField;
use Sylius\ShowUi\Model\Field\StringField;
use Symfony\Component\PropertyInfo\PropertyTypeExtractorInterface;

/**
 * Guesses the field from PHP types (property types, PHPDoc...) using symfony/property-info.
 */
final class PropertyInfoFieldGuesser implements FieldGuesserInterface
{
    public function __construct(
        private readonly ?PropertyTypeExtractorInterface $typeExtractor,
    ) {
    }

    public function guess(string $class, string $property): ?FieldGuess
    {
        $type = null === $this->typeExtractor ? null : PropertyType::extract($this->typeExtractor, $class, $property);

        return null === $type ? null : $this->guessFromType($type);
    }

    private function guessFromType(PropertyType $type): ?FieldGuess
    {
        if ($type->enum) {
            return new FieldGuess(EnumField::class, [], FieldGuess::HIGH_CONFIDENCE);
        }

        if ($type->collection) {
            return new FieldGuess(AssociationField::class, ['display_mode' => AssociationField::MODE_INLINE], FieldGuess::MEDIUM_CONFIDENCE);
        }

        if (null !== $type->className) {
            if (is_a($type->className, \DateTimeInterface::class, true)) {
                return new FieldGuess(DateTimeField::class, [], FieldGuess::HIGH_CONFIDENCE);
            }

            return new FieldGuess(AssociationField::class, [], FieldGuess::LOW_CONFIDENCE);
        }

        if ($type->bool) {
            return new FieldGuess(BooleanField::class, [], FieldGuess::HIGH_CONFIDENCE);
        }

        if ($type->number) {
            return new FieldGuess(NumberField::class, [], FieldGuess::HIGH_CONFIDENCE);
        }

        if ($type->string) {
            return new FieldGuess(StringField::class, [], FieldGuess::LOW_CONFIDENCE);
        }

        return null;
    }
}
