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
     * Schemes a link may use. Relative URLs (no scheme) are always allowed.
     */
    public const SAFE_URL_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /**
     * True for relative URLs and for the schemes of SAFE_URL_SCHEMES: anything else (javascript:, data:, vbscript:,
     * file:…) must never end up in an href.
     *
     * Browsers ignore tabs and line breaks inside a URL and control characters around it, so they are removed
     * before the scheme is read: "java\tscript:" is a javascript: URL.
     */
    public static function isSafeUrl(string $url): bool
    {
        $scheme = self::scheme($url);

        return null === $scheme || \in_array($scheme, self::SAFE_URL_SCHEMES, true);
    }

    /**
     * Like isSafeUrl(), plus inline images (data:image/…), which are safe in an <img src> but never as a link.
     */
    public static function isSafeImageSource(string $source): bool
    {
        if (self::isSafeUrl($source)) {
            return true;
        }

        return 'data' === self::scheme($source) && str_starts_with(strtolower(self::normalizeUrl($source)), 'data:image/');
    }

    /**
     * The lowercased scheme of the URL as a browser reads it, null for a relative URL.
     */
    private static function scheme(string $url): ?string
    {
        // A colon before the first "/", "?" or "#" ends a scheme; "/a:b" or "?t=10:30" are relative.
        if (1 !== preg_match('~^([^/?#]*):~', self::normalizeUrl($url), $matches)) {
            return null;
        }

        return strtolower($matches[1]);
    }

    /**
     * Removes the characters browsers ignore when they parse a URL: ASCII control characters and spaces.
     */
    private static function normalizeUrl(string $url): string
    {
        return (string) preg_replace('/[\x00-\x20\x7F]+/', '', $url);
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
