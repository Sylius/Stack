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

namespace Tests\Sylius\ShowUi\Unit\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\ShowUi\Model\Value;

enum ValueBackedStatus: string
{
    case Draft = 'draft';
}

enum ValuePureStatus
{
    case Pending;
}

/**
 * @internal
 */
final class ValueTest extends TestCase
{
    #[DataProvider('emptyValues')]
    public function testIsEmpty(mixed $value, bool $empty): void
    {
        self::assertSame($empty, Value::isEmpty($value));
    }

    /**
     * @return iterable<string, array{mixed, bool}>
     */
    public static function emptyValues(): iterable
    {
        yield 'null' => [null, true];
        yield 'empty string' => ['', true];
        yield 'empty array' => [[], true];
        yield 'empty countable' => [new \ArrayObject([]), true];
        yield 'empty generator' => [(static fn (): \Generator => yield from [])(), true];
        yield 'zero' => [0, false];
        yield 'false' => [false, false];
        yield 'space' => [' ', false];
        yield 'filled array' => [['a'], false];
        yield 'filled iterator' => [new \ArrayIterator(['a']), false];
    }

    public function testToString(): void
    {
        self::assertSame('', Value::toString(null));
        self::assertSame('1', Value::toString(true));
        self::assertSame('draft', Value::toString(ValueBackedStatus::Draft));
        self::assertSame('Pending', Value::toString(ValuePureStatus::Pending));
        self::assertSame('a | b', Value::toString(['a', 'b'], ' | '));
    }

    public function testKey(): void
    {
        self::assertSame('draft', Value::key(ValueBackedStatus::Draft));
        self::assertSame('Pending', Value::key(ValuePureStatus::Pending));
        self::assertSame(3, Value::key(3));
        self::assertSame('new', Value::key('new'));
        self::assertSame('1', Value::key(true));
    }

    public function testIsSafeUrl(): void
    {
        self::assertTrue(Value::isSafeUrl('https://example.com'));
        self::assertTrue(Value::isSafeUrl('/media/a.png'));
        self::assertFalse(Value::isSafeUrl('javascript:alert(1)'));
        self::assertFalse(Value::isSafeUrl('  JavaScript:alert(1)'));
        self::assertFalse(Value::isSafeUrl('data:text/html;base64,xx'));
        self::assertFalse(Value::isSafeUrl('vbscript:x'));
    }
}
