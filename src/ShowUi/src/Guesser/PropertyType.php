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

use Symfony\Component\PropertyInfo\PropertyTypeExtractorInterface;
use Symfony\Component\PropertyInfo\Type as LegacyType;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\CollectionType;
use Symfony\Component\TypeInfo\Type\EnumType;
use Symfony\Component\TypeInfo\Type\NullableType;
use Symfony\Component\TypeInfo\Type\ObjectType;
use Symfony\Component\TypeInfo\TypeIdentifier;

/**
 * What the field guessing needs to know about the PHP type of a property, read with symfony/type-info
 * (Symfony 7.4 and later) or with the property types of symfony/property-info (Symfony 6.4).
 *
 * @internal
 */
final class PropertyType
{
    /**
     * @param string|null       $className            class of the property, when it holds a single object
     * @param class-string|null $collectionValueClass class of the items, when the property is a collection of objects
     */
    private function __construct(
        public readonly bool $enum = false,
        public readonly bool $collection = false,
        public readonly ?string $className = null,
        public readonly ?string $collectionValueClass = null,
        public readonly bool $bool = false,
        public readonly bool $number = false,
        public readonly bool $string = false,
    ) {
    }

    /**
     * @param class-string $class
     */
    public static function extract(PropertyTypeExtractorInterface $extractor, string $class, string $property): ?self
    {
        if (method_exists($extractor, 'getType')) {
            /** @var Type|null $type */
            $type = $extractor->getType($class, $property);

            return null === $type ? null : self::fromType($type);
        }

        /** @var list<LegacyType>|null $types */
        $types = $extractor->getTypes($class, $property);

        return null === $types || [] === $types ? null : self::fromLegacyTypes($types);
    }

    private static function fromType(Type $type): self
    {
        $type = $type instanceof NullableType ? $type->getWrappedType() : $type;

        $collectionValueClass = null;
        if ($type instanceof CollectionType) {
            $itemType = $type->getCollectionValueType();
            $itemType = $itemType instanceof NullableType ? $itemType->getWrappedType() : $itemType;
            $collectionValueClass = $itemType instanceof ObjectType ? self::existingClass($itemType->getClassName()) : null;
        }

        return new self(
            enum: $type instanceof EnumType,
            collection: $type instanceof CollectionType || $type->isIdentifiedBy(TypeIdentifier::ARRAY, TypeIdentifier::ITERABLE),
            className: $type instanceof ObjectType ? $type->getClassName() : null,
            collectionValueClass: $collectionValueClass,
            bool: $type->isIdentifiedBy(TypeIdentifier::BOOL, TypeIdentifier::TRUE, TypeIdentifier::FALSE),
            number: $type->isIdentifiedBy(TypeIdentifier::INT, TypeIdentifier::FLOAT),
            string: $type->isIdentifiedBy(TypeIdentifier::STRING),
        );
    }

    /**
     * @param non-empty-list<LegacyType> $types
     */
    private static function fromLegacyTypes(array $types): self
    {
        $builtinTypes = array_map(static fn (LegacyType $type): string => $type->getBuiltinType(), $types);
        $is = static fn (string ...$expected): bool => [] !== array_intersect($builtinTypes, $expected);

        if (1 !== \count($types)) {
            // A union type only answers questions about its builtin types, like its symfony/type-info counterpart.
            return new self(
                collection: $is('array', 'iterable'),
                bool: $is('bool', 'true', 'false'),
                number: $is('int', 'float'),
                string: $is('string'),
            );
        }

        $type = $types[0];
        $className = 'object' === $type->getBuiltinType() ? $type->getClassName() : null;

        $collectionValueClass = null;
        if ($type->isCollection()) {
            $itemTypes = $type->getCollectionValueTypes();
            $collectionValueClass = 1 === \count($itemTypes) && 'object' === $itemTypes[0]->getBuiltinType()
                ? self::existingClass($itemTypes[0]->getClassName())
                : null;
        }

        return new self(
            enum: null !== $className && enum_exists($className),
            collection: $type->isCollection() || $is('array', 'iterable'),
            className: $className,
            collectionValueClass: $collectionValueClass,
            bool: $is('bool', 'true', 'false'),
            number: $is('int', 'float'),
            string: $is('string'),
        );
    }

    /**
     * @return class-string|null
     */
    private static function existingClass(?string $className): ?string
    {
        return null !== $className && (class_exists($className) || interface_exists($className)) ? $className : null;
    }
}
