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

namespace Sylius\ShowUi\Model;

interface ElementInterface
{
    /**
     * Unique name of the element among its siblings.
     */
    public function getName(): string;

    /**
     * Type used to resolve the Twig template (see "sylius_show_ui.templates").
     */
    public function getType(): string;

    /**
     * @return array<string, mixed>
     */
    public function getOptions(): array;

    public function getOption(string $key, mixed $default = null): mixed;

    public function setOption(string $key, mixed $value): static;

    /**
     * Replaces every option.
     *
     * @param array<string, mixed> $options
     */
    public function setOptions(array $options): static;

    /**
     * Merges options into the existing ones.
     *
     * @param array<string, mixed> $options
     */
    public function withOptions(array $options): static;

    public function removeOption(string $key): static;

    /**
     * @return array<string, mixed>
     */
    public function getAttributes(): array;

    public function setAttribute(string $key, mixed $value): static;

    /**
     * Replaces every HTML attribute.
     *
     * @param array<string, mixed> $attributes
     */
    public function setAttributes(array $attributes): static;

    /**
     * Merges HTML attributes into the existing ones.
     *
     * @param array<string, mixed> $attributes
     */
    public function withAttributes(array $attributes): static;

    public function removeAttribute(string $key): static;

    public function addClass(string ...$classes): static;

    public function removeClass(string ...$classes): static;

    /**
     * Returns the label (translation key or plain text), false to hide it, or null to let the renderer generate one.
     */
    public function getLabel(): string|false|null;

    public function setLabel(string|false|null $label): static;

    public function getTranslationDomain(): ?string;

    public function setTranslationDomain(?string $translationDomain): static;

    /**
     * Custom template overriding the one configured for the element type.
     */
    public function getTemplate(): ?string;

    public function setTemplate(?string $template): static;

    public function getPriority(): int;

    public function setPriority(int $priority): static;

    public function isEnabled(): bool;

    public function setEnabled(bool $enabled): static;
}
