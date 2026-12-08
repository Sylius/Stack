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

class ImageField extends AbstractField
{
    public const SHAPE_SQUARE = 'square';

    public const SHAPE_ROUNDED = 'rounded';

    public const SHAPE_CIRCLE = 'circle';

    public function getType(): string
    {
        return 'image';
    }

    public function setShape(string $shape): static
    {
        return $this->setOption('shape', $shape);
    }

    public function getShape(): string
    {
        $shape = $this->getOption('shape', self::SHAPE_SQUARE);

        return \is_string($shape) ? $shape : self::SHAPE_SQUARE;
    }

    /**
     * Size of the image (xs, sm, md, lg, xl), null for the theme's default size.
     */
    public function setSize(?string $size): static
    {
        return $this->setOption('size', $size);
    }

    public function getSize(): ?string
    {
        $size = $this->getOption('size');

        return \is_string($size) ? $size : null;
    }

    /**
     * Wraps the image in a link opening the full-size picture.
     */
    public function setLightbox(bool $lightbox = true): static
    {
        return $this->setOption('lightbox', $lightbox);
    }

    public function hasLightbox(): bool
    {
        return true === $this->getOption('lightbox', false);
    }

    /**
     * Prefix prepended to the value (e.g. a media base path or a CDN host).
     */
    public function setBasePath(?string $basePath): static
    {
        return $this->setOption('base_path', $basePath);
    }

    public function getBasePath(): ?string
    {
        $basePath = $this->getOption('base_path');

        return \is_string($basePath) ? $basePath : null;
    }

    /**
     * The image URL: the base path followed by the value. Null when it is neither a safe URL nor an inline image
     * (data:image/…).
     */
    public function getSource(mixed $value): ?string
    {
        $source = ($this->getBasePath() ?? '') . Value::toString($value);

        return Value::isSafeImageSource($source) ? $source : null;
    }

    /**
     * Target of the lightbox link, null without lightbox or when the source is not a safe URL.
     */
    public function getLightboxHref(mixed $value): ?string
    {
        $source = $this->getSource($value);

        return $this->hasLightbox() && null !== $source && Value::isSafeUrl($source) ? $source : null;
    }
}
