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

namespace TestApplication\Sylius\ShowUi\Show;

use Sylius\ShowUi\Attribute\AsShow;
use Sylius\ShowUi\Builder\ShowBuilder;
use Sylius\ShowUi\Model\Color;
use Sylius\ShowUi\Model\Field\AssociationField;
use Sylius\ShowUi\Model\Field\BadgeField;
use Sylius\ShowUi\Model\Field\BooleanField;
use Sylius\ShowUi\Model\Field\CollectionField;
use Sylius\ShowUi\Model\Field\DateTimeField;
use Sylius\ShowUi\Model\Field\EnumField;
use Sylius\ShowUi\Model\Field\FileField;
use Sylius\ShowUi\Model\Field\IconField;
use Sylius\ShowUi\Model\Field\ImageField;
use Sylius\ShowUi\Model\Field\NumberField;
use Sylius\ShowUi\Model\Field\ProgressField;
use Sylius\ShowUi\Model\Field\SensitiveField;
use Sylius\ShowUi\Model\Field\StatusField;
use Sylius\ShowUi\Model\Field\StringField;
use Sylius\ShowUi\Model\Field\TwigField;
use Sylius\ShowUi\Model\Field\UrlField;
use Sylius\ShowUi\Model\Layout\Card;
use Sylius\ShowUi\Model\Layout\Column;
use Sylius\ShowUi\Model\Layout\Datagrid;
use Sylius\ShowUi\Model\Layout\DetailsTable;
use Sylius\ShowUi\Model\Layout\Hook;
use Sylius\ShowUi\Model\Layout\Section;
use Sylius\ShowUi\Model\Layout\SideNav;
use Sylius\ShowUi\Model\Layout\SideNavDivider;
use Sylius\ShowUi\Model\Layout\Tab;
use Sylius\ShowUi\Model\Layout\Tabs;
use Sylius\ShowUi\Model\Layout\Template;
use TestApplication\Sylius\ShowUi\Entity\Book;

/**
 * Showcase of every layout element and field type, rendered by the theme of the kernel (see TestApplication\Sylius\ShowUi\Kernel).
 */
#[AsShow(resourceClass: Book::class, name: 'app_book')]
final class BookShow
{
    private const STATUS_COLORS = ['draft' => 'secondary', 'published' => 'success', 'archived' => 'danger'];

    private const CATEGORY_COLORS = [
        'fiction' => 'primary',
        'mystery' => 'success',
        'science-fiction' => 'info',
        'fantasy' => 'warning',
        'history' => 'secondary',
        'technology' => 'danger',
    ];

    private const CATEGORY_LABELS = [
        'fiction' => 'Fiction',
        'mystery' => 'Mystery',
        'science-fiction' => 'Science fiction',
        'fantasy' => 'Fantasy',
        'history' => 'History',
        'technology' => 'Technology',
    ];

    public function __invoke(ShowBuilder $show, Book $book): void
    {
        $show->withChildren(
            SideNav::create('dashboard')->withChildren(
                Tab::create('main')->setLabel('Dashboard')->withChildren($this->dashboard()),
                Tab::create('fields')->setLabel('Texts, numbers & dates')->withChildren($this->fields()),
                Tab::create('details')->setLabel('Details & Links')->withChildren(
                    Card::create('tags_card')->setLabel('Tags')->withChildren(
                        BadgeField::create('tags')->setPill()->setOutline()->setDefaultColor(Color::Primary),
                    ),
                    Card::create('links_card')->setLabel('External links')->withChildren(
                        UrlField::create('websiteUrl')->setLabel('Website')->setNewTab(),
                        FileField::create('excerpt')->setPath('websiteUrl')->setLabel('Download an excerpt'),
                    ),
                ),
                SideNavDivider::create('secret')->setLabel('Secret'),
                Tab::create('sensitive_data')->setLabel('Sensitive data')->withChildren(
                    Card::create('sensitive_card')->setLabel('Sensitive examples')->withChildren(
                        SensitiveField::create('price')->setLabel('Blurred price (hover to reveal)')->setBlurred('8px'),
                        SensitiveField::create('websiteUrl')->setLabel('Masked URL (last 4 visible)')->setMasked('●', 4),
                        SensitiveField::create('status')->setLabel('Fully masked status')->setMasked(),
                    ),
                ),
            ),
            Tabs::create('more')->withChildren(
                Tab::create('relations')->setLabel('Relationships')->withChildren($this->relations()),
                Tab::create('details_table')->setLabel('Details table')->withChildren(
                    DetailsTable::create('properties')
                        ->withFields('title', 'category', 'available', 'publishedAt')
                        ->withChildren(
                            NumberField::create('price')->setDecimals(2)->setSuffix(' €'),
                            StatusField::create('status')->setAnimated()->setColorMapping(self::STATUS_COLORS),
                            ImageField::create('coverImage')->setLabel('Cover')->setShape(ImageField::SHAPE_ROUNDED),
                            AssociationField::create('editions')->setDisplayMode(AssociationField::MODE_LIST)->setLabelProperty('name'),
                        ),
                ),
                Tab::create('datagrid')->setLabel('Datagrid')->withChildren(
                    Datagrid::create('properties_grid')->withFields('title', 'price', 'status', 'publishedAt', 'author'),
                ),
                Tab::create('custom_twig')->setLabel('Custom Twig & hooks')->withChildren(
                    Template::create('custom_card')
                        ->setTemplate('custom_card.html.twig')
                        ->setContext(['greeting' => 'Hello from Template::setContext()']),
                    // Hookables configured in config/packages/sylius_twig_hooks.yaml
                    Hook::create('promotion')->setHookName('app.book.show.promotion'),
                ),
            ),
        );
    }

    private function dashboard(): Section
    {
        return Section::create('top_section')->withChildren(
            Column::create('left')->setWidth(6)->withChildren(
                Card::create('identity')
                    ->setLabel('Identity')
                    ->withFields('title', 'price', 'publishedAt'), // guessed from the Doctrine mapping
            ),
            Column::create(6)->withChildren(
                Card::create('status_card')->setLabel('Status & progress')->withChildren(
                    StatusField::create('status')->setAnimated()->setColorMapping(self::STATUS_COLORS),
                    ProgressField::create('progress')->setLabel('Reading progress')->setColor(Color::Info),
                    BadgeField::create('available')->setLabel('Available')->setColorMapping(['1' => Color::Success, '' => Color::Warning]),
                    EnumField::create('category')->setLabel('Category (enum)')->setChoices(self::CATEGORY_LABELS)->setBadge(self::CATEGORY_COLORS),
                ),
            ),
            Column::create(12)->withChildren(
                Card::create('media')->setLabel('Visuals')->withChildren(
                    ImageField::create('coverImage')->setLabel('Cover image')->setSize('xl')->setShape(ImageField::SHAPE_ROUNDED)->setLightbox(),
                    StringField::create('author_name')->setPath('author.name')->setLabel('Author'),
                ),
            ),
        );
    }

    private function fields(): Section
    {
        return Section::create('fields_section')->withChildren(
            Column::create(6)->withChildren(
                Card::create('texts')->setLabel('Texts')->withChildren(
                    StringField::create('summary')->setMultiline(),
                    StringField::create('excerpt')->setPath('summary')->setLabel('Excerpt (30 characters)')->setMaxLength(30),
                ),
                Card::create('booleans')->setLabel('Booleans')->withChildren(
                    BooleanField::create('available')->setLabel('Available (badge)'),
                    BooleanField::create('available_text')->setPath('available')->setLabel('Available (text)')->setBadge(false),
                ),
            ),
            Column::create(6)->withChildren(
                Card::create('numbers')->setLabel('Numbers & dates')->withChildren(
                    NumberField::create('price')->setPrefix('€ ')->setDecimals(2),
                    NumberField::create('stock_number')->setPath('stock')->setLabel('Stock')->setSuffix(' copies'),
                    TwigField::create('stock')->setLabel('Stock (TwigField)')->setTemplate('field/stock.html.twig'),
                    DateTimeField::create('updatedAt')->setLabel('Updated at (Paris)')->setFormat('d/m/Y H:i')->setTimezone('Europe/Paris'),
                ),
                Card::create('icons')->setLabel('Icons')->withChildren(
                    IconField::create('icon')->setLabel('Icon (icon set of the theme)'),
                    IconField::create('logo')->setLabel('Inline SVG')->setSvgAllowed(),
                ),
            ),
        );
    }

    private function relations(): Section
    {
        return Section::create('relations_section')->withChildren(
            Column::create(3)->withChildren(
                Card::create('author_card')->setLabel('Author (to-one)')->withChildren(
                    AssociationField::create('author')->setLabelProperty('name')->setRoute('app_author_show'),
                ),
            ),
            Column::create(3)->withChildren(
                Card::create('editions_list')->setLabel('Editions as list')->withChildren(
                    AssociationField::create('editions')->setDisplayMode(AssociationField::MODE_LIST)->setLabelProperty('name'),
                ),
            ),
            Column::create(3)->withChildren(
                Card::create('editions_badges')->setLabel('Editions as badges')->withChildren(
                    AssociationField::create('editions')->setDisplayMode(AssociationField::MODE_BADGE)->setLabelProperty('name')->setBadgeColor(Color::Info),
                ),
            ),
            Column::create(3)->withChildren(
                Card::create('editions_links')->setLabel('Editions as links')->withChildren(
                    AssociationField::create('editions')
                        ->setDisplayMode(AssociationField::MODE_INLINE)
                        ->setLabelProperty('name')
                        ->setRoute('app_book_show'),
                ),
            ),
            Column::create(12)->withChildren(
                Card::create('editions_table')->setLabel('Editions as table')->withChildren(
                    CollectionField::create('editions')->setLabel(false)->withFields(
                        StringField::create('name')->setLabel('Edition'),
                        StringField::create('book')->setPath('book.title')->setLabel('Book'),
                    ),
                ),
            ),
        );
    }
}
