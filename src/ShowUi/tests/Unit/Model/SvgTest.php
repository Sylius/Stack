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
use Sylius\ShowUi\Model\Svg;

/**
 * @internal
 */
final class SvgTest extends TestCase
{
    public function testIconsAreKept(): void
    {
        $icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 2l3 7h7l-5.5 4 2 7L12 16l-6.5 4 2-7L2 9h7z"/><circle cx="12" cy="12" r="3"/></svg>';

        self::assertSame($icon, Svg::sanitize($icon));
    }

    public function testInternalReferencesAreKept(): void
    {
        $icon = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10"><defs><linearGradient id="g"><stop offset="0" stop-color="red"/></linearGradient><symbol id="s"><rect width="10" height="10"/></symbol></defs><use href="#s" fill="url(#g)"/><use xlink:href="#s"/><text x="1" y="9">A &amp; B</text></svg>';

        self::assertSame($icon, Svg::sanitize($icon));
    }

    #[DataProvider('provideUnsafeSvgs')]
    public function testUnsafeContentIsRemoved(string $svg, string $expected): void
    {
        self::assertSame($expected, Svg::sanitize($svg));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideUnsafeSvgs(): iterable
    {
        yield 'script' => ['<svg><script>alert(1)</script><path d="M0 0"/></svg>', '<svg><path d="M0 0"/></svg>'];
        yield 'event handler' => ['<svg onload="alert(1)"><path d="M0 0" onclick="alert(1)"/></svg>', '<svg><path d="M0 0"/></svg>'];
        yield 'event handler, mixed case' => ['<svg OnLoad="alert(1)"/>', '<svg/>'];
        yield 'foreignObject' => ['<svg><foreignObject><iframe xmlns="http://www.w3.org/1999/xhtml" src="javascript:alert(1)"/></foreignObject></svg>', '<svg/>'];
        yield 'link' => ['<svg><a href="javascript:alert(1)"><path d="M0 0"/></a></svg>', '<svg/>'];
        yield 'javascript href on use' => ['<svg><use href="javascript:alert(1)"/></svg>', '<svg><use/></svg>'];
        yield 'external href on use' => ['<svg xmlns:xlink="http://www.w3.org/1999/xlink"><use xlink:href="https://evil.example/a.svg#x"/></svg>', '<svg xmlns:xlink="http://www.w3.org/1999/xlink"><use/></svg>'];
        yield 'animation changing an attribute' => ['<svg><set attributeName="href" to="javascript:alert(1)"/><animate attributeName="href" values="javascript:alert(1)"/></svg>', '<svg/>'];
        yield 'style element (applies to the whole page)' => ['<svg><style>body{display:none}</style></svg>', '<svg/>'];
        yield 'style attribute' => ['<svg style="background:url(https://evil.example/)"/>', '<svg/>'];
        yield 'external url() in a paint' => ['<svg><path d="M0 0" fill="url(https://evil.example/#a)"/></svg>', '<svg><path d="M0 0"/></svg>'];
        yield 'image' => ['<svg><image href="https://evil.example/a.png"/></svg>', '<svg/>'];
        yield 'element of another namespace' => ['<svg><x:script xmlns:x="http://www.w3.org/1999/xhtml">alert(1)</x:script></svg>', '<svg/>'];
        yield 'processing instruction and comment' => ['<svg><?php echo 1; ?><!-- <script>alert(1)</script> --></svg>', '<svg/>'];
        yield 'CDATA' => ['<svg><text><![CDATA[<script>alert(1)</script>]]></text></svg>', '<svg><text/></svg>'];
    }

    #[DataProvider('provideInvalidSvgs')]
    public function testInvalidSvgsAreRejected(string $svg): void
    {
        self::assertNull(Svg::sanitize($svg));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideInvalidSvgs(): iterable
    {
        yield 'not XML' => ['<svg><path></svg>'];
        yield 'not an svg root' => ['<div><svg/></div>'];
        yield 'html around' => ['<img src=x onerror=alert(1)><svg/>'];
        yield 'doctype with entities' => ['<!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]><svg><text>&x;</text></svg>'];
        yield 'empty' => [''];
    }
}
