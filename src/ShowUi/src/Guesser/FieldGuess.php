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

use Sylius\ShowUi\Model\AbstractField;

/**
 * Result of a field guess. When several guessers answer, the guess with the highest confidence wins.
 *
 * @experimental The guessers of Show UI, of the default grid and of the default resource form may share a common
 *               contract: this API can change in a minor version until then.
 */
final class FieldGuess
{
    public const VERY_HIGH_CONFIDENCE = 3;

    public const HIGH_CONFIDENCE = 2;

    public const MEDIUM_CONFIDENCE = 1;

    public const LOW_CONFIDENCE = 0;

    /**
     * @param class-string<AbstractField> $fieldClass
     * @param array<string, mixed>        $options
     */
    public function __construct(
        public readonly string $fieldClass,
        public readonly array $options = [],
        public readonly int $confidence = self::MEDIUM_CONFIDENCE,
    ) {
    }

    public function createField(string $name): AbstractField
    {
        return $this->fieldClass::create($name, $this->options);
    }
}
