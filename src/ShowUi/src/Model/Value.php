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

/**
 * Rules shared by every field to read a raw value: emptiness, string conversion, lookup key, URL safety.
 */
final class Value
{
    private function __construct()
    {
    }

    /**
     * Null, an empty string and an empty iterable are empty; false and 0 are not.
     */
    public static function isEmpty(mixed $value): bool
    {
        return match (true) {
            null === $value, '' === $value, [] === $value => true,
            $value instanceof \Countable => 0 === \count($value),
            $value instanceof \Traversable => !self::hasItem($value),
            default => false,
        };
    }

    /**
     * Converts any value to a displayable string: enums, dates, booleans, iterables and stringable objects are supported.
     */
    public static function toString(mixed $value, string $separator = ', '): string
    {
        return match (true) {
            null === $value => '',
            \is_bool($value) => $value ? '1' : '0',
            \is_scalar($value), $value instanceof \Stringable => (string) $value,
            $value instanceof \BackedEnum => (string) $value->value,
            $value instanceof \UnitEnum => $value->name,
            $value instanceof \DateTimeInterface => $value->format(\DateTimeInterface::ATOM),
            is_iterable($value) => implode($separator, array_map(static fn (mixed $item): string => self::toString($item, $separator), \is_array($value) ? array_values($value) : iterator_to_array($value, false))),
            default => get_debug_type($value),
        };
    }

    /**
     * Key used to look a value up in a map (choices, colors): backed enums by value, pure enums by case name, scalars as is.
     */
    public static function key(mixed $value): int|string
    {
        return match (true) {
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \UnitEnum => $value->name,
            \is_int($value), \is_string($value) => $value,
            default => self::toString($value),
        };
    }

    /**
     * False for script-executing schemes (javascript:, data:, vbscript:), which must never end up in an href or a src.
     */
    public static function isSafeUrl(string $url): bool
    {
        return 1 !== preg_match('/^\s*(javascript|data|vbscript):/i', $url);
    }

    /**
     * @param \Traversable<mixed> $value
     */
    private static function hasItem(\Traversable $value): bool
    {
        foreach ($value as $ignored) {
            return true;
        }

        return false;
    }
}
