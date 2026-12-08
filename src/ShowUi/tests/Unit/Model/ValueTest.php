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

    #[DataProvider('provideSafeUrls')]
    public function testSafeUrlsAreAccepted(string $url): void
    {
        self::assertTrue(Value::isSafeUrl($url));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideSafeUrls(): iterable
    {
        yield 'https' => ['https://example.com'];
        yield 'http, mixed case' => ['HTTP://example.com/a?b=c#d'];
        yield 'mailto' => ['mailto:contact@example.com'];
        yield 'tel' => ['tel:+33123456789'];
        yield 'absolute path' => ['/media/a.png'];
        yield 'relative path' => ['media/a.png'];
        yield 'dot relative path' => ['./a.png'];
        yield 'protocol relative' => ['//cdn.example.com/a.png'];
        yield 'query only' => ['?page=2'];
        yield 'fragment only' => ['#top'];
        yield 'colon after a slash' => ['/a:b'];
        yield 'colon in the query' => ['?time=10:30'];
        yield 'empty' => [''];
    }

    #[DataProvider('provideUnsafeUrls')]
    public function testUnsafeUrlsAreRejected(string $url): void
    {
        self::assertFalse(Value::isSafeUrl($url));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideUnsafeUrls(): iterable
    {
        yield 'javascript' => ['javascript:alert(1)'];
        yield 'javascript, leading spaces and mixed case' => ['  JavaScript:alert(1)'];
        yield 'javascript, tab inside the scheme' => ["java\tscript:alert(1)"];
        yield 'javascript, line feed inside the scheme' => ["java\nscript:alert(1)"];
        yield 'javascript, carriage return inside the scheme' => ["java\rscript:alert(1)"];
        yield 'javascript, leading control character' => ["\x00javascript:alert(1)"];
        yield 'javascript, leading vertical tab' => ["\x0Bjavascript:alert(1)"];
        yield 'javascript, tab before the colon' => ["javascript\t:alert(1)"];
        yield 'data' => ['data:text/html;base64,xx'];
        yield 'data image' => ['data:image/svg+xml;base64,xx'];
        yield 'vbscript' => ['vbscript:x'];
        yield 'file' => ['file:///etc/passwd'];
        yield 'ftp' => ['ftp://example.com/a'];
        yield 'unknown scheme' => ['foo:bar'];
    }
}
