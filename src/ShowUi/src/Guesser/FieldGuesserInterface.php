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

/**
 * Guesses the field type of one property, given by the show definition. Guessers never decide which properties are
 * displayed.
 *
 * @experimental The guessers of Show UI, of the default grid and of the default resource form may share a common
 *               contract: this API can change in a minor version until then.
 */
interface FieldGuesserInterface
{
    /**
     * @param class-string $class
     */
    public function guess(string $class, string $property): ?FieldGuess;
}
