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

final class ChainFieldGuesser implements FieldGuesserInterface
{
    /**
     * @param iterable<FieldGuesserInterface> $guessers
     */
    public function __construct(
        private readonly iterable $guessers,
    ) {
    }

    public function guess(string $class, string $property): ?FieldGuess
    {
        $best = null;

        foreach ($this->guessers as $guesser) {
            $guess = $guesser->guess($class, $property);

            if (null !== $guess && (null === $best || $guess->confidence > $best->confidence)) {
                $best = $guess;
            }

            if (FieldGuess::VERY_HIGH_CONFIDENCE === $best?->confidence) {
                break;
            }
        }

        return $best;
    }
}
