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

namespace Sylius\ShowUi\Model\Field;

use Sylius\ShowUi\Model\AbstractField;
use Sylius\ShowUi\Model\ChildrenTrait;
use Sylius\ShowUi\Model\CompositeElementInterface;

/**
 * Renders an iterable value as a table: each child field is a column, resolved against every item.
 * Children given by name (withFields('name', 'price')) are guessed from the item class.
 */
class CollectionField extends AbstractField implements CompositeElementInterface
{
    use ChildrenTrait;

    public function getType(): string
    {
        return 'collection';
    }

    /**
     * Class of the items, used to guess the fields given by name. Defaults to the one found in the PHP types of the
     * collection property (e.g. "@var Collection<int, Variant>").
     *
     * @param class-string|null $itemClass
     */
    public function setItemClass(?string $itemClass): static
    {
        return $this->setOption('item_class', $itemClass);
    }

    /**
     * @return class-string|null
     */
    public function getItemClass(): ?string
    {
        $itemClass = $this->getOption('item_class');

        return \is_string($itemClass) && class_exists($itemClass) ? $itemClass : null;
    }

    /**
     * Defaults to "sylius.ui.no_results_to_display" (translated).
     */
    public function getEmptyValue(): string
    {
        return $this->hasOption('empty_value') ? parent::getEmptyValue() : 'sylius.ui.no_results_to_display';
    }
}
