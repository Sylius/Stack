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

namespace Tests\Sylius\ShowUi\Unit\Guesser;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\ShowUi\Guesser\AutoFieldResolver;
use Sylius\ShowUi\Guesser\ChainFieldGuesser;
use Sylius\ShowUi\Guesser\FieldGuess;
use Sylius\ShowUi\Guesser\FieldGuesserInterface;
use Sylius\ShowUi\Guesser\NameFieldGuesser;
use Sylius\ShowUi\Guesser\PropertyInfoFieldGuesser;
use Sylius\ShowUi\Model\Field\AssociationField;
use Sylius\ShowUi\Model\Field\BooleanField;
use Sylius\ShowUi\Model\Field\CollectionField;
use Sylius\ShowUi\Model\Field\DateTimeField;
use Sylius\ShowUi\Model\Field\EnumField;
use Sylius\ShowUi\Model\Field\ImageField;
use Sylius\ShowUi\Model\Field\NumberField;
use Sylius\ShowUi\Model\Field\StringField;
use Sylius\ShowUi\Model\Field\UrlField;
use Sylius\ShowUi\Model\Layout\Card;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\PropertyInfo\PropertyTypeExtractorInterface;
use Symfony\Component\PropertyInfo\Type as LegacyType;
use Symfony\Component\TypeInfo\Type;

/**
 * @internal
 */
final class FieldGuesserTest extends TestCase
{
    /**
     * @param class-string|null $expected
     */
    #[DataProvider('provideNames')]
    public function testNameGuesser(string $property, ?string $expected): void
    {
        self::assertSame($expected, (new NameFieldGuesser())->guess(\stdClass::class, $property)?->fieldClass);
    }

    /**
     * @return iterable<array{string, class-string|null}>
     */
    public static function provideNames(): iterable
    {
        yield ['createdAt', DateTimeField::class];
        yield ['created_at', DateTimeField::class];
        yield ['birthDate', DateTimeField::class];
        yield ['status', null];
        yield ['format', null];
        yield ['candidate', null];
        yield ['isEnabled', BooleanField::class];
        yield ['hasStock', BooleanField::class];
        yield ['isbn', null];
        yield ['issue', null];
        yield ['avatar', ImageField::class];
        yield ['coverImageUrl', ImageField::class];
        yield ['website', UrlField::class];
        yield ['name', null];
    }

    /**
     * @param class-string $expected
     */
    #[DataProvider('provideProperties')]
    public function testPropertyInfoGuesser(string $property, string $expected, int $confidence): void
    {
        $guess = (new PropertyInfoFieldGuesser(new ReflectionExtractor()))->guess(GuessedResource::class, $property);

        self::assertNotNull($guess);
        self::assertSame($expected, $guess->fieldClass);
        self::assertSame($confidence, $guess->confidence);
    }

    /**
     * @return iterable<array{string, class-string, int}>
     */
    public static function provideProperties(): iterable
    {
        yield ['name', StringField::class, FieldGuess::LOW_CONFIDENCE];
        yield ['enabled', BooleanField::class, FieldGuess::HIGH_CONFIDENCE];
        yield ['price', NumberField::class, FieldGuess::HIGH_CONFIDENCE];
        yield ['createdAt', DateTimeField::class, FieldGuess::HIGH_CONFIDENCE];
        yield ['state', EnumField::class, FieldGuess::HIGH_CONFIDENCE];
        yield ['tags', AssociationField::class, FieldGuess::MEDIUM_CONFIDENCE];
        yield ['parent', AssociationField::class, FieldGuess::LOW_CONFIDENCE];
    }

    public function testPropertyInfoGuesserWithoutExtractor(): void
    {
        self::assertNull((new PropertyInfoFieldGuesser(null))->guess(GuessedResource::class, 'name'));
    }

    public function testChainKeepsTheMostConfidentGuess(): void
    {
        $chain = new ChainFieldGuesser([
            new PropertyInfoFieldGuesser(new ReflectionExtractor()),
            new NameFieldGuesser(),
        ]);

        // string type (low) vs name convention (medium)
        self::assertSame(ImageField::class, $chain->guess(GuessedResource::class, 'avatarUrl')?->fieldClass);
        // bool type (high) wins
        self::assertSame(BooleanField::class, $chain->guess(GuessedResource::class, 'enabled')?->fieldClass);
        self::assertNull($chain->guess(GuessedResource::class, 'unknown'));
    }

    public function testChainStopsAtVeryHighConfidence(): void
    {
        $never = $this->createMock(FieldGuesserInterface::class);
        $never->expects(self::never())->method('guess');

        $chain = new ChainFieldGuesser([
            new class() implements FieldGuesserInterface {
                public function guess(string $class, string $property): ?FieldGuess
                {
                    return new FieldGuess(UrlField::class, [], FieldGuess::VERY_HIGH_CONFIDENCE);
                }
            },
            $never,
        ]);

        self::assertSame(UrlField::class, $chain->guess(GuessedResource::class, 'name')?->fieldClass);
    }

    public function testAutoFieldResolverReplacesAutoFieldsRecursively(): void
    {
        $card = Card::create('root')->withChildren(
            Card::create('nested')->withFields('enabled')->withChildren(StringField::create('kept')),
        )->withFields('createdAt', 'unknown', 'parent.name');

        $card->getChild('createdAt')?->setLabel('Created');

        (new AutoFieldResolver(new ChainFieldGuesser([
            new PropertyInfoFieldGuesser(new ReflectionExtractor()),
            new NameFieldGuesser(),
        ])))->resolve($card, GuessedResource::class);

        self::assertSame(['nested', 'createdAt', 'unknown', 'parent.name'], array_keys($card->getAllChildren()));
        self::assertInstanceOf(BooleanField::class, $card->find('nested.enabled'));
        self::assertInstanceOf(StringField::class, $card->find('nested.kept'));
        self::assertInstanceOf(DateTimeField::class, $card->getChild('createdAt'));
        self::assertSame('Created', $card->getChild('createdAt')->getLabel());
        self::assertInstanceOf(StringField::class, $card->getChild('unknown'));
        self::assertInstanceOf(StringField::class, $card->getChild('parent.name'));
    }

    public function testCollectionColumnsAreGuessedFromTheItemClass(): void
    {
        $card = Card::create('root')->withChildren(
            CollectionField::create('children')->setItemClass(GuessedResource::class)->withFields('enabled', 'createdAt'),
        );

        $this->resolver()->resolve($card, GuessedParent::class);

        $collection = $card->getChild('children');
        self::assertInstanceOf(CollectionField::class, $collection);
        self::assertInstanceOf(BooleanField::class, $collection->getChild('enabled'));
        self::assertInstanceOf(DateTimeField::class, $collection->getChild('createdAt'));
    }

    public function testCollectionItemClassIsGuessedFromThePropertyType(): void
    {
        if (!class_exists(Type::class)) {
            self::markTestSkipped('symfony/type-info is not installed.');
        }

        $typeExtractor = new class() implements PropertyTypeExtractorInterface {
            public function getType(string $class, string $property, array $context = []): ?Type
            {
                return 'children' === $property ? Type::nullable(Type::list(Type::object(GuessedResource::class))) : null;
            }

            public function getTypes(string $class, string $property, array $context = []): ?array
            {
                return null;
            }
        };

        $card = Card::create('root')->withFields(CollectionField::create('children')->withFields('enabled'), 'unknown');

        $this->resolver($typeExtractor)->resolve($card, GuessedParent::class);

        self::assertInstanceOf(BooleanField::class, $card->find('children.enabled'));
    }

    public function testCollectionItemClassIsGuessedFromTheLegacyPropertyTypes(): void
    {
        $card = Card::create('root')->withFields(CollectionField::create('children')->withFields('enabled'), 'unknown');

        $this->resolver($this->legacyTypeExtractor())->resolve($card, GuessedParent::class);

        self::assertInstanceOf(BooleanField::class, $card->find('children.enabled'));
    }

    /**
     * @param class-string $expected
     */
    #[DataProvider('provideLegacyProperties')]
    public function testPropertyInfoGuesserWithLegacyPropertyTypes(string $property, string $expected, int $confidence): void
    {
        $guess = (new PropertyInfoFieldGuesser($this->legacyTypeExtractor()))->guess(GuessedResource::class, $property);

        self::assertNotNull($guess);
        self::assertSame($expected, $guess->fieldClass);
        self::assertSame($confidence, $guess->confidence);
    }

    /**
     * @return iterable<array{string, class-string, int}>
     */
    public static function provideLegacyProperties(): iterable
    {
        yield from self::provideProperties();
        yield ['children', AssociationField::class, FieldGuess::MEDIUM_CONFIDENCE];
        yield ['identifier', NumberField::class, FieldGuess::HIGH_CONFIDENCE];
    }

    public function testCollectionColumnsFallBackToStringsWithoutItemClass(): void
    {
        $card = Card::create('root')->withFields(CollectionField::create('children')->withFields('enabled'));

        $this->resolver()->resolve($card, GuessedParent::class);

        self::assertInstanceOf(StringField::class, $card->find('children.enabled'));
    }

    /**
     * Extractor of Symfony 6.4, which only knows the property types of symfony/property-info.
     */
    private function legacyTypeExtractor(): PropertyTypeExtractorInterface
    {
        if (!class_exists(LegacyType::class)) {
            self::markTestSkipped('The property types of symfony/property-info were removed in Symfony 8.');
        }

        return new class() implements PropertyTypeExtractorInterface {
            public function getTypes(string $class, string $property, array $context = []): ?array
            {
                return match ($property) {
                    'name', 'avatarUrl' => [new LegacyType(LegacyType::BUILTIN_TYPE_STRING)],
                    'enabled' => [new LegacyType(LegacyType::BUILTIN_TYPE_BOOL)],
                    'price' => [new LegacyType(LegacyType::BUILTIN_TYPE_FLOAT)],
                    'createdAt' => [new LegacyType(LegacyType::BUILTIN_TYPE_OBJECT, true, \DateTimeImmutable::class)],
                    'state' => [new LegacyType(LegacyType::BUILTIN_TYPE_OBJECT, false, GuessedState::class)],
                    'tags' => [new LegacyType(LegacyType::BUILTIN_TYPE_ARRAY, false, null, true, new LegacyType(LegacyType::BUILTIN_TYPE_INT), new LegacyType(LegacyType::BUILTIN_TYPE_STRING))],
                    'parent' => [new LegacyType(LegacyType::BUILTIN_TYPE_OBJECT, true, GuessedResource::class)],
                    'children' => [new LegacyType(LegacyType::BUILTIN_TYPE_ARRAY, false, null, true, new LegacyType(LegacyType::BUILTIN_TYPE_INT), new LegacyType(LegacyType::BUILTIN_TYPE_OBJECT, false, GuessedResource::class))],
                    // int|string
                    'identifier' => [new LegacyType(LegacyType::BUILTIN_TYPE_INT), new LegacyType(LegacyType::BUILTIN_TYPE_STRING)],
                    default => null,
                };
            }
        };
    }

    private function resolver(?PropertyTypeExtractorInterface $typeExtractor = null): AutoFieldResolver
    {
        return new AutoFieldResolver(new ChainFieldGuesser([
            new PropertyInfoFieldGuesser(new ReflectionExtractor()),
            new NameFieldGuesser(),
        ]), $typeExtractor);
    }
}

final class GuessedParent
{
    /** @var list<GuessedResource> */
    public array $children = [];
}

enum GuessedState: string
{
    case New = 'new';
}

final class GuessedResource
{
    public string $name = '';

    public bool $enabled = false;

    public float $price = 0.0;

    public ?\DateTimeImmutable $createdAt = null;

    public GuessedState $state = GuessedState::New;

    /** @var list<string> */
    public array $tags = [];

    public ?self $parent = null;

    public string $avatarUrl = '';
}
