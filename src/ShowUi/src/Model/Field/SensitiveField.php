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

/**
 * Hides a sensitive value: blurred until hovered, or masked with a character.
 */
class SensitiveField extends AbstractField
{
    public const MODE_BLUR = 'blur';

    public const MODE_MASK = 'mask';

    public function getType(): string
    {
        return 'sensitive';
    }

    /**
     * Blurs the value until it is hovered or focused.
     */
    public function setBlurred(string $radius = '5px'): static
    {
        return $this->withOptions(['mode' => self::MODE_BLUR, 'blur_radius' => $radius]);
    }

    /**
     * Replaces the value with a character.
     *
     * @param int $visibleCharacters number of trailing characters left visible
     */
    public function setMasked(string $maskCharacter = '*', int $visibleCharacters = 0): static
    {
        return $this->withOptions(['mode' => self::MODE_MASK, 'char' => $maskCharacter, 'visible' => $visibleCharacters]);
    }

    public function getMode(): string
    {
        $mode = $this->getOption('mode');

        return \is_string($mode) ? $mode : self::MODE_BLUR;
    }

    public function getBlurRadius(): string
    {
        $radius = $this->getOption('blur_radius');

        return \is_string($radius) ? $radius : '5px';
    }

    public function isBlurred(): bool
    {
        return self::MODE_BLUR === $this->getMode();
    }

    public function isMasked(): bool
    {
        return self::MODE_MASK === $this->getMode();
    }

    public function getMaskCharacter(): string
    {
        $char = $this->getOption('char');

        return \is_string($char) ? $char : '*';
    }

    /**
     * Number of trailing characters left visible by the mask.
     */
    public function getVisibleCharacters(): int
    {
        $visible = $this->getOption('visible');

        return \is_int($visible) ? max(0, $visible) : 0;
    }

    /**
     * The value as text: masked (only the trailing visible characters are kept), or as is when blurred.
     * A blurred value is in the HTML: blurring hides it from onlookers, not from the page source.
     */
    public function format(mixed $value): string
    {
        $text = Value::toString($value);

        if (!$this->isMasked()) {
            return $text;
        }

        $length = mb_strlen($text);
        $visible = min($this->getVisibleCharacters(), $length);

        return str_repeat($this->getMaskCharacter(), $length - $visible) . mb_substr($text, $length - $visible);
    }
}
