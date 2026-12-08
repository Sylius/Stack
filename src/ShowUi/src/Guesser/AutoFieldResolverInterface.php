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

use Sylius\ShowUi\Model\CompositeElementInterface;

/**
 * @experimental The guessers of Show UI, of the default grid and of the default resource form may share a common
 *               contract: this API can change in a minor version until then.
 */
interface AutoFieldResolverInterface
{
    /**
     * Replaces every AutoField of the tree by the field guessed for the given resource class (a StringField when
     * nothing can be guessed). The columns of a CollectionField are guessed for the class of its items.
     *
     * @param class-string|null $resourceClass null when the class is unknown
     */
    public function resolve(CompositeElementInterface $element, ?string $resourceClass): void;
}
