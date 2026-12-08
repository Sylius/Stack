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

namespace Tests\Sylius\ShowUi\Unit\Model;

use PHPUnit\Framework\TestCase;
use Sylius\ShowUi\Builder\ShowBuilder;
use Sylius\ShowUi\Exception\InvalidShowException;
use Sylius\ShowUi\Model\Color;
use Sylius\ShowUi\Model\Field\AssociationField;
use Sylius\ShowUi\Model\Field\AutoField;
use Sylius\ShowUi\Model\Field\BadgeField;
use Sylius\ShowUi\Model\Field\EnumField;
use Sylius\ShowUi\Model\Field\ProgressField;
use Sylius\ShowUi\Model\Field\SensitiveField;
use Sylius\ShowUi\Model\Field\StatusField;
use Sylius\ShowUi\Model\Field\StringField;
use Sylius\ShowUi\Model\Layout\Card;
use Sylius\ShowUi\Model\Layout\Column;
use Sylius\ShowUi\Model\Layout\Section;
use Sylius\ShowUi\Model\Layout\SideNav;
use Sylius\ShowUi\Model\Layout\SideNavDivider;
use Sylius\ShowUi\Model\Layout\Tab;
use Sylius\ShowUi\Model\Layout\Tabs;

/**
 * @internal
 */
final class ElementTest extends TestCase
{
    public function testFieldPathDefaultsToItsName(): void
    {
        $field = StringField::create('title');

        self::assertSame('title', $field->getPath());
        self::assertSame('author.name', $field->setPath('author.name')->getPath());
        self::assertSame('author.name', StringField::create('author', ['path' => 'author.name'])->getPath());
    }

    public function testClassesAreMergedWithoutDuplicates(): void
    {
        $card = Card::create('card')->addClass('foo bar', 'foo')->addClass('baz');

        self::assertSame(['class' => 'foo bar baz'], $card->getAttributes());
        self::assertSame(['class' => 'foo baz'], $card->removeClass('bar')->getAttributes());
    }

    public function testChildrenAreSortedByPriorityAndDisabledOnesAreHidden(): void
    {
        $card = Card::create('card')->withChildren(
            StringField::create('a'),
            StringField::create('b')->setPriority(10),
            StringField::create('c')->setEnabled(false),
            StringField::create('d'),
        );

        self::assertSame(['b', 'a', 'd'], array_keys($card->getChildren()));
        self::assertSame(['a', 'b', 'c', 'd'], array_keys($card->getAllChildren()));
    }

    public function testWithFieldsCreatesAutoFieldsFromNames(): void
    {
        $card = Card::create('card')->withFields('name', StringField::create('title'), 'createdAt');

        self::assertSame(['name', 'title', 'createdAt'], array_keys($card->getAllChildren()));
        self::assertInstanceOf(AutoField::class, $card->getChild('name'));
        self::assertInstanceOf(StringField::class, $card->getChild('title'));
        self::assertInstanceOf(AutoField::class, $card->getChild('createdAt'));
    }

    public function testAddFieldAcceptsANameOrAField(): void
    {
        $card = Card::create('card')->addField('name')->addField(StringField::create('title'));

        self::assertInstanceOf(AutoField::class, $card->getChild('name'));
        self::assertInstanceOf(StringField::class, $card->getChild('title'));
    }

    public function testOptionsCanBeMergedReplacedAndRemoved(): void
    {
        $field = StringField::create('name', ['a' => 1])->withOptions(['b' => 2]);

        self::assertSame(['a' => 1, 'b' => 2], $field->getOptions());
        self::assertSame(['a' => 1], $field->removeOption('b')->getOptions());
        self::assertSame(['c' => 3], $field->setOptions(['c' => 3])->getOptions());
    }

    public function testAttributesCanBeMergedReplacedAndRemoved(): void
    {
        $card = Card::create('card')->setAttribute('id', 'x')->withAttributes(['data-foo' => 'bar']);

        self::assertSame(['id' => 'x', 'data-foo' => 'bar'], $card->getAttributes());
        self::assertSame(['id' => 'x'], $card->removeAttribute('data-foo')->getAttributes());
        self::assertSame(['title' => 't'], $card->setAttributes(['title' => 't'])->getAttributes());
    }

    public function testTypedChildrenHelpers(): void
    {
        $tabs = Tabs::create('tabs')->withTabs(Tab::create('a'), Tab::create('b'));
        $nav = SideNav::create('nav')->withItems(Tab::create('a'), SideNavDivider::create('sep'), Tab::create('b'));

        self::assertSame(['a', 'b'], array_keys($tabs->getChildren()));
        self::assertSame(['a', 'sep', 'b'], array_keys($nav->getChildren()));
        self::assertSame(['a', 'b'], array_keys($nav->getPanes()));
        self::assertTrue($nav->isDivider($nav->getChildren()['sep']));
        self::assertFalse($nav->isDivider($nav->getChildren()['a']));
    }

    public function testGridLayoutsWrapNonColumnChildrenInAFullWidthColumn(): void
    {
        $side = Column::create('side', ['width' => 4]);
        $section = Section::create('row')->withChildren($side, Card::create('details')->setPriority(10));

        $columns = $section->getColumns();

        self::assertSame(['details', 'side'], array_keys($columns));
        self::assertSame($side, $columns['side']);
        self::assertSame(12, $columns['details']->getWidth());
        self::assertSame(['details'], array_keys($columns['details']->getChildren()));
        self::assertSame(['side'], array_keys(Card::create('card')->withChildren($side)->getColumns()));
    }

    public function testReplaceChildKeepsThePosition(): void
    {
        $card = Card::create('card')->withFields('a', 'b', 'c')->replaceChild('b', StringField::create('x'));

        self::assertSame(['a', 'x', 'c'], array_keys($card->getAllChildren()));
    }

    public function testFindWalksTheTree(): void
    {
        $show = ShowBuilder::create('show')->withChildren(
            Section::create('main')->withChildren(
                Column::create('left')->withChildren(Card::create('card')->withFields('name')),
            ),
        );

        self::assertInstanceOf(AutoField::class, $show->find('main.left.card.name'));
        self::assertNull($show->find('main.left.unknown'));
        self::assertNull($show->find('main.left.card.name.deeper'));
    }

    public function testColumnAcceptsAWidthAsName(): void
    {
        $column = Column::create(6);

        self::assertSame(6, $column->getWidth());
        self::assertStringStartsWith('column_', $column->getName());
        self::assertSame('md', $column->getBreakpoint());
        self::assertSame(12, Column::create('full')->getWidth());
    }

    public function testFieldOptionsHaveTypedAccessors(): void
    {
        $badge = BadgeField::create('status', ['outline' => true, 'color_mapping' => ['active' => 'success']]);

        self::assertTrue($badge->isOutline());
        self::assertFalse($badge->isPill());
        self::assertSame(['active' => 'success'], $badge->getColorMapping());
        self::assertSame('secondary', $badge->getDefaultColor());
    }

    public function testColorsAcceptTheEnumOrItsValue(): void
    {
        $badge = BadgeField::create('status')
            ->setColorMapping(['active' => Color::Success, 'archived' => 'danger'])
            ->setDefaultColor(Color::Info)
        ;

        self::assertSame(['active' => 'success', 'archived' => 'danger'], $badge->getColorMapping());
        self::assertSame('info', $badge->getDefaultColor());
        self::assertSame('primary', AssociationField::create('customer')->getBadgeColor());
        self::assertNull(ProgressField::create('progress')->getColor());
        self::assertSame('warning', ProgressField::create('progress')->setColor(Color::Warning)->getColor());
        self::assertSame('info', EnumField::create('state')->setBadge(['new' => Color::Info])->getBadgeColor('new'));
    }

    public function testThemeSpecificColorsAreRejected(): void
    {
        $this->expectException(InvalidShowException::class);
        $this->expectExceptionMessage('Invalid color "green", expected one of "primary", "secondary", "success", "info", "warning", "danger".');

        StatusField::create('status')->setColorMapping(['active' => 'green'])->getColorMapping();
    }

    public function testCardCanBeFlush(): void
    {
        self::assertFalse(Card::create('general')->isFlush());
        self::assertTrue(Card::create('general')->setFlush()->isFlush());
        self::assertFalse(Card::create('general')->setFlush()->setFlush(false)->isFlush());
    }

    public function testSensitiveFieldModes(): void
    {
        $field = SensitiveField::create('iban');

        self::assertSame(SensitiveField::MODE_BLUR, $field->getMode());
        self::assertSame('5px', $field->getBlurRadius());
        self::assertTrue($field->isBlurred());
        self::assertSame('8px', $field->setBlurred('8px')->getBlurRadius());

        $field->setMasked('•', 4);

        self::assertSame(SensitiveField::MODE_MASK, $field->getMode());
        self::assertSame('•', $field->getMaskCharacter());
        self::assertSame(4, $field->getVisibleCharacters());
        self::assertTrue($field->isMasked());
        self::assertFalse($field->isBlurred());
    }

    public function testMergeStateFromCopiesPresentation(): void
    {
        $auto = AutoField::create('name')
            ->setLabel('app.ui.name')
            ->setTranslationDomain('admin')
            ->setTemplate('custom.html.twig')
            ->setPriority(5)
            ->setAttribute('data-foo', 'bar')
            ->setPath('fullName')
        ;

        $field = StringField::create('name')->mergeStateFrom($auto);

        self::assertSame('app.ui.name', $field->getLabel());
        self::assertSame('admin', $field->getTranslationDomain());
        self::assertSame('custom.html.twig', $field->getTemplate());
        self::assertSame(5, $field->getPriority());
        self::assertSame(['data-foo' => 'bar'], $field->getAttributes());
        self::assertSame('fullName', $field->getPath());
    }
}
