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

namespace Tests\Sylius\ShowUi\Functional\Application\Show;

use Sylius\ShowUi\Attribute\AsShow;
use Sylius\ShowUi\Builder\ShowBuilder;
use Sylius\ShowUi\Model\Field\AssociationField;
use Sylius\ShowUi\Model\Field\EnumField;
use Sylius\ShowUi\Model\Field\SensitiveField;
use Sylius\ShowUi\Model\Field\StringField;
use Sylius\ShowUi\Model\Layout\Card;
use Sylius\ShowUi\Model\Layout\Column;
use Sylius\ShowUi\Model\Layout\DetailsTable;
use Sylius\ShowUi\Model\Layout\Hook;
use Sylius\ShowUi\Model\Layout\Section;
use Sylius\ShowUi\Model\Layout\Tab;
use Sylius\ShowUi\Model\Layout\Tabs;
use Tests\Sylius\ShowUi\Functional\Application\Model\Book;

#[AsShow(resourceClass: Book::class, name: 'app_book')]
final class BookShow
{
    public function __invoke(ShowBuilder $show, Book $book): void
    {
        $show->withChildren(
            Section::create('main')->withChildren(
                Column::create('left')->setWidth(8)->withChildren(
                    Card::create('general')
                        ->setLabel('General')
                        ->withChildren(
                            StringField::create('title')->setLabel('Title'),
                            AssociationField::create('author')
                                ->setLabel('Author')
                                ->setRoute('app_author_show'),
                        )
                        ->withFields('available', 'pages', 'publishedAt', 'tags', 'coverImage'),
                ),
                Column::create(4)->withChildren(
                    Card::create('meta')->setHeader(false)->withChildren(
                        EnumField::create('status')->setLabel('Status')->setBadge(['published' => 'success']),
                        SensitiveField::create('isbn')->setLabel('ISBN')->setMasked('#', 4),
                    ),
                    Hook::create('extra')->setHookName('app.book.show.extra'),
                ),
            ),
            Tabs::create('details')->withChildren(
                Tab::create('summary')->setLabel('Summary')->withChildren(
                    DetailsTable::create('summary_table')->withChildren(
                        StringField::create('title')->setLabel('Title'),
                    ),
                ),
            ),
        );
    }
}
