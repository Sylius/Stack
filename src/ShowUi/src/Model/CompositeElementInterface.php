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

interface CompositeElementInterface extends ElementInterface
{
    public function addChild(ElementInterface $element): static;

    public function withChildren(ElementInterface ...$elements): static;

    /**
     * Adds a field; a field given by its name has its type guessed from the resource metadata.
     */
    public function addField(FieldInterface|string $field): static;

    /**
     * Adds fields; fields given by their name have their type guessed from the resource metadata.
     */
    public function withFields(FieldInterface|string ...$fields): static;

    public function hasChild(string $name): bool;

    public function getChild(string $name): ?ElementInterface;

    public function removeChild(string $name): static;

    public function replaceChild(string $name, ElementInterface $element): static;

    /**
     * Returns enabled children sorted by priority (highest first).
     *
     * @return array<string, ElementInterface>
     */
    public function getChildren(): array;

    /**
     * Returns every child, including the disabled ones, in insertion order.
     *
     * @return array<string, ElementInterface>
     */
    public function getAllChildren(): array;

    /**
     * Finds a descendant using a dot-separated path of names (e.g. "general.details.name").
     */
    public function find(string $path): ?ElementInterface;
}
