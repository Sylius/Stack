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
use Tests\Sylius\ShowUi\Functional\Application\Model\Author;

/**
 * Show registered without a name: it is named after its service id.
 */
#[AsShow(resourceClass: Author::class, priority: -10)]
final class AuthorSummaryShow
{
    public function __invoke(ShowBuilder $show, Author $author): void
    {
        $show->withChildren(Card::create('summary')->setLabel('Summary')->withFields('name'));
    }
}
