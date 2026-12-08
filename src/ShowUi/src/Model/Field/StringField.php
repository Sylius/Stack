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
use Sylius\ShowUi\Model\Value;

class StringField extends AbstractField
{
    public function getType(): string
    {
        return 'string';
    }

    /**
     * Converts new lines to <br> tags.
     */
    public function setMultiline(bool $multiline = true): static
    {
        return $this->setOption('multiline', $multiline);
    }

    public function isMultiline(): bool
    {
        return true === $this->getOption('multiline', false);
    }

    /**
     * Truncates the value to the given length (null to disable).
     */
    public function setMaxLength(?int $maxLength): static
    {
        return $this->setOption('max_length', $maxLength);
    }

    public function getMaxLength(): ?int
    {
        $maxLength = $this->getOption('max_length');

        return \is_int($maxLength) ? $maxLength : null;
    }

    /**
     * The value as text, truncated to the max length (an ellipsis is appended).
     */
    public function format(mixed $value): string
    {
        $text = Value::toString($value);
        $maxLength = $this->getMaxLength();

        return null !== $maxLength && mb_strlen($text) > $maxLength ? mb_substr($text, 0, $maxLength) . '…' : $text;
    }
}
