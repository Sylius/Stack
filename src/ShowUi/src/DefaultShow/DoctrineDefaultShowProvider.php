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

namespace Sylius\ShowUi\DefaultShow;

use Doctrine\ORM\Mapping\ClassMetadata as OrmClassMetadata;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Doctrine\Persistence\Mapping\MappingException;
use Sylius\ShowUi\Builder\ShowBuilder;
use Sylius\ShowUi\Exception\ShowNotFoundException;
use Sylius\ShowUi\Model\Layout\Card;
use Sylius\ShowUi\Model\Layout\DetailsTable;

/**
 * Default show of Doctrine entities: one details table listing the mapped properties, in declaration order.
 *
 * Skipped: identifiers, embedded properties, to-many associations, to-one associations whose target cannot be
 * displayed as a string (no __toString()), and properties named like secrets (password, token, secret, salt...).
 */
final class DoctrineDefaultShowProvider implements DefaultShowProviderInterface
{
    public const NAME_PREFIX = 'default:';

    /** Words of a property name (camelCase or snake_case) that mark it as sensitive. */
    private const SENSITIVE_WORDS = ['password', 'secret', 'token', 'salt', 'hash', 'credentials'];

    /** @var array<class-string, list<string>|null> */
    private array $properties = [];

    public function __construct(
        private readonly ?ManagerRegistry $registry,
    ) {
    }

    public static function getShowName(string $resourceClass): string
    {
        return self::NAME_PREFIX . $resourceClass;
    }

    public function supports(string $resourceClass): bool
    {
        return null !== $this->getProperties($resourceClass);
    }

    public function provide(string $resourceClass): ShowBuilder
    {
        $properties = $this->getProperties($resourceClass) ?? throw new ShowNotFoundException(sprintf('No default show for "%s": it is not a Doctrine entity.', $resourceClass));

        // Named after the entity class, not the class of a Doctrine proxy.
        $name = self::getShowName($this->getMetadata($resourceClass)?->getName() ?? $resourceClass);

        return ShowBuilder::create($name)->withChildren(
            Card::create('general')->setLabel(false)->setFlush()->withChildren(
                DetailsTable::create('properties')->withFields(...$properties),
            ),
        );
    }

    /**
     * @param class-string $resourceClass
     *
     * @return list<string>|null null when the class is not an entity
     */
    private function getProperties(string $resourceClass): ?array
    {
        if (\array_key_exists($resourceClass, $this->properties)) {
            return $this->properties[$resourceClass];
        }

        $metadata = $this->getMetadata($resourceClass);

        if (null === $metadata || ($metadata instanceof OrmClassMetadata && ($metadata->isMappedSuperclass || $metadata->isEmbeddedClass))) {
            return $this->properties[$resourceClass] = null;
        }

        $mapped = [];

        foreach ($metadata->getFieldNames() as $field) {
            // Fields of embeddables are mapped as "address.street".
            if (!str_contains($field, '.') && !$metadata->isIdentifier($field)) {
                $mapped[$field] = true;
            }
        }

        foreach ($metadata->getAssociationNames() as $association) {
            if ($this->isDisplayableAssociation($metadata, $association)) {
                $mapped[$association] = true;
            }
        }

        $mapped = array_filter($mapped, static fn (string $property): bool => !self::isSensitive($property), \ARRAY_FILTER_USE_KEY);

        return $this->properties[$resourceClass] = $this->sortByDeclaration($metadata, array_keys($mapped));
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function isDisplayableAssociation(ClassMetadata $metadata, string $association): bool
    {
        if ($metadata->isIdentifier($association) || $metadata->isCollectionValuedAssociation($association)) {
            return false;
        }

        $target = $metadata->getAssociationTargetClass($association);

        return null !== $target && is_subclass_of($target, \Stringable::class);
    }

    private static function isSensitive(string $property): bool
    {
        $words = preg_split('/_|(?<=[a-z0-9])(?=[A-Z])/', $property) ?: [$property];

        foreach ($words as $word) {
            if (\in_array(strtolower($word), self::SENSITIVE_WORDS, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Doctrine lists fields and associations separately: keep the order of the class, then the one of its parents.
     *
     * @param ClassMetadata<object> $metadata
     * @param list<string>          $properties
     *
     * @return list<string>
     */
    private function sortByDeclaration(ClassMetadata $metadata, array $properties): array
    {
        $declared = [];

        for ($class = $metadata->getReflectionClass(); false !== $class; $class = $class->getParentClass()) {
            foreach ($class->getProperties() as $property) {
                if ($property->getDeclaringClass()->getName() === $class->getName()) {
                    $declared[] = $property->getName();
                }
            }
        }

        $sorted = array_values(array_intersect($declared, $properties));

        return [...$sorted, ...array_values(array_diff($properties, $sorted))];
    }

    /**
     * @param class-string $class
     *
     * @return ClassMetadata<object>|null
     */
    private function getMetadata(string $class): ?ClassMetadata
    {
        $manager = $this->registry?->getManagerForClass($class);

        if (null === $manager) {
            return null;
        }

        try {
            return $manager->getClassMetadata($class);
        } catch (MappingException) {
            return null;
        }
    }
}
