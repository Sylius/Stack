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

namespace App\Grid;

use App\Entity\Book;
use App\Enum\BookCategory;
use Sylius\Bundle\GridBundle\Builder\Action\ShowAction;
use Sylius\Bundle\GridBundle\Builder\Field\EnumField;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Bundle\GridBundle\Builder\Filter\EnumFilter;
use Sylius\Bundle\GridBundle\Builder\Filter\StringFilter;
use Sylius\Bundle\GridBundle\Builder\GridBuilderInterface;
use Sylius\Component\Grid\Attribute\AsGrid;

#[AsGrid(resourceClass: Book::class)]
final class LiveBookGrid
{
    public function __invoke(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder
            ->setRepositoryMethod('createForBookGrid', ["@=variables['bookId']"])
            ->setLimits([5, 10, 20])
            ->withFilters(
                StringFilter::create('search', ['title'])
                    ->setLabel('sylius.ui.search'),
                StringFilter::create('author', ['authorName'])
                    ->setLabel('app.ui.author'),
                EnumFilter::create(name: 'category', enumClass: BookCategory::class, field: 'category')
                    ->addFormOption('choice_value', fn (?BookCategory $enum) => $enum?->value)
                    ->addFormOption('choice_label', fn (BookCategory $choice) => ucfirst($choice->value))
                    ->setLabel('app.ui.category'),
            )
            ->withFields(
                StringField::create('title')->setLabel('app.ui.title')->setSortable(true),
                StringField::create('authorName')->setLabel('app.ui.author_name')->setSortable(true),
                EnumField::create('category')->setLabel('app.ui.category')->setSortable(true),
            )
            ->withItemActions(
                ShowAction::create(),
            )
        ;
    }
}
