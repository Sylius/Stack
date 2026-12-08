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
use Sylius\ShowUi\Model\Layout\Card;
use Tests\Sylius\ShowUi\Functional\Application\Model\Book;

/**
 * Alternative show for books, only used when explicitly requested by name.
 */
#[AsShow(resourceClass: Book::class, name: 'app_book_compact', priority: -10)]
final class EbookShow
{
    public function __invoke(ShowBuilder $show, Book $book): void
    {
        $show->withChildren(Card::create('compact')->setLabel('Compact')->withFields('title'));
    }
}
