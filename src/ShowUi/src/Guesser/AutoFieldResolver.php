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

use Sylius\ShowUi\Model\AbstractField;
use Sylius\ShowUi\Model\CompositeElementInterface;
use Sylius\ShowUi\Model\Field\AutoField;
use Sylius\ShowUi\Model\Field\CollectionField;
use Sylius\ShowUi\Model\Field\StringField;
use Symfony\Component\PropertyInfo\PropertyTypeExtractorInterface;

final class AutoFieldResolver implements AutoFieldResolverInterface
{
    public function __construct(
        private readonly FieldGuesserInterface $guesser,
        private readonly ?PropertyTypeExtractorInterface $typeExtractor = null,
    ) {
    }

    public function resolve(CompositeElementInterface $element, ?string $resourceClass): void
    {
        foreach ($element->getAllChildren() as $name => $child) {
            if ($child instanceof AutoField) {
                $child = $this->createField($child, $resourceClass);
                $element->replaceChild($name, $child);
            }

            if ($child instanceof CollectionField) {
                // The columns of a collection describe its items, not the resource.
                $this->resolve($child, $child->getItemClass() ?? $this->guessItemClass($child, $resourceClass));
            } elseif ($child instanceof CompositeElementInterface) {
                $this->resolve($child, $resourceClass);
            }
        }
    }

    /**
     * @param class-string|null $resourceClass
     */
    private function createField(AutoField $autoField, ?string $resourceClass): AbstractField
    {
        $path = $autoField->getPath();

        // Nested paths ("customer.email") cannot be guessed from the resource class.
        $guess = null === $resourceClass || str_contains($path, '.') ? null : $this->guesser->guess($resourceClass, $path);

        $field = null !== $guess ? $guess->createField($autoField->getName()) : StringField::create($autoField->getName());

        return $field->mergeStateFrom($autoField);
    }

    /**
     * Item class from the PHP type of the collection property, e.g. "@var Collection<int, Variant>" or "Variant[]".
     *
     * @param class-string|null $resourceClass
     *
     * @return class-string|null
     */
    private function guessItemClass(CollectionField $collection, ?string $resourceClass): ?string
    {
        $path = $collection->getPath();

        if (null === $resourceClass || null === $this->typeExtractor || str_contains($path, '.')) {
            return null;
        }

        return PropertyType::extract($this->typeExtractor, $resourceClass, $path)?->collectionValueClass;
    }
}
