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

use PHPUnit\Framework\TestCase;
use Sylius\ShowUi\Model\Color;
use Sylius\ShowUi\Model\Field\BadgeField;
use Sylius\ShowUi\Model\Field\EnumField;
use Sylius\ShowUi\Model\Field\FileField;
use Sylius\ShowUi\Model\Field\IconField;
use Sylius\ShowUi\Model\Field\ImageField;
use Sylius\ShowUi\Model\Field\ProgressField;
use Sylius\ShowUi\Model\Field\SensitiveField;
use Sylius\ShowUi\Model\Field\StatusField;
use Sylius\ShowUi\Model\Field\StringField;
use Sylius\ShowUi\Model\Field\UrlField;

enum PresentationStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}

enum PresentationPureStatus
{
    case Pending;
}

/**
 * The presentation rules of fields, shared by every theme.
 *
 * @internal
 */
final class FieldPresentationTest extends TestCase
{
    public function testStringIsTruncated(): void
    {
        self::assertSame('Héllo', StringField::create('a')->format('Héllo'));
        self::assertSame('Hél…', StringField::create('a')->setMaxLength(3)->format('Héllo'));
        self::assertSame('draft', StringField::create('a')->format(PresentationStatus::Draft));
    }

    public function testSensitiveValueIsMasked(): void
    {
        self::assertSame('FR7612', SensitiveField::create('iban')->format('FR7612'), 'blurred values are kept');
        self::assertSame('******', SensitiveField::create('iban')->setMasked()->format('FR7612'));
        self::assertSame('••••12', SensitiveField::create('iban')->setMasked('•', 2)->format('FR7612'));
        self::assertSame('ab', SensitiveField::create('iban')->setMasked('*', 10)->format('ab'));
    }

    public function testProgressPercent(): void
    {
        self::assertSame(42.5, ProgressField::create('p')->getPercent(42.5));
        self::assertSame(100.0, ProgressField::create('p')->getPercent(150));
        self::assertSame(0.0, ProgressField::create('p')->getPercent(-5));
        self::assertSame(33.3, ProgressField::create('p')->setMax(3)->getPercent(1));
        self::assertSame(0.0, ProgressField::create('p')->setMax(0)->getPercent(1));
        self::assertSame(0.0, ProgressField::create('p')->getPercent('abc'));
    }

    public function testEnumLabelsAndBadges(): void
    {
        $field = EnumField::create('status')->setChoices(['draft' => 'Brouillon']);

        self::assertSame('Brouillon', $field->getChoiceLabel(PresentationStatus::Draft));
        self::assertSame('Published', $field->getChoiceLabel(PresentationStatus::Published));
        self::assertSame('Pending', $field->getChoiceLabel(PresentationPureStatus::Pending));
        self::assertSame('Brouillon', $field->getChoiceLabel('draft'));
        self::assertSame('other', $field->getChoiceLabel('other'));

        self::assertFalse($field->hasBadge());
        self::assertTrue($field->setBadge(true)->hasBadge());
        self::assertSame('secondary', $field->getBadgeColor(PresentationStatus::Draft));
        self::assertSame('success', $field->setBadge(['published' => Color::Success])->getBadgeColor(PresentationStatus::Published));
        self::assertTrue($field->hasBadge());
    }

    public function testColorMapping(): void
    {
        $badge = BadgeField::create('tags')->setColorMapping(['Pending' => Color::Warning, 'draft' => 'info'])->setDefaultColor(Color::Primary);

        self::assertSame('warning', $badge->getColorFor(PresentationPureStatus::Pending));
        self::assertSame('info', $badge->getColorFor(PresentationStatus::Draft));
        self::assertSame('primary', $badge->getColorFor('unknown'));
        self::assertSame('secondary', StatusField::create('state')->getColorFor('unknown'));
        self::assertSame(['a', 'b'], $badge->getItems(new \ArrayIterator(['x' => 'a', 'y' => 'b'])));
        self::assertSame(['a'], $badge->getItems('a'));
    }

    public function testUnsafeUrlsAreNotLinked(): void
    {
        self::assertSame('https://example.com', UrlField::create('url')->getHref('https://example.com'));
        self::assertNull(UrlField::create('url')->getHref('javascript:alert(1)'));
        self::assertNull(FileField::create('file')->getHref(' data:text/html,x'));
        self::assertNull(UrlField::create('url')->getHref("java\tscript:alert(1)"));
        self::assertNull(FileField::create('file')->getHref("java\nscript:alert(1)"));
        self::assertSame('report.pdf', FileField::create('file')->getFileName('/media/2024/report.pdf'));
        self::assertSame('report.pdf', FileField::create('file')->getFileName('report.pdf'));
    }

    public function testImageSourceAndLightbox(): void
    {
        $image = ImageField::create('picture')->setBasePath('/media/');

        self::assertSame('/media/a.png', $image->getSource('a.png'));
        self::assertNull($image->getLightboxHref('a.png'), 'no lightbox by default');
        self::assertSame('/media/a.png', $image->setLightbox()->getLightboxHref('a.png'));
        self::assertNull(ImageField::create('picture')->setLightbox()->getLightboxHref('javascript:alert(1)'));
        self::assertNull(ImageField::create('picture')->setLightbox()->getLightboxHref("java\tscript:alert(1)"));
    }

    public function testUnsafeImageSourcesAreNotRendered(): void
    {
        $image = ImageField::create('picture');

        self::assertSame('https://cdn.example.com/a.png', $image->getSource('https://cdn.example.com/a.png'));
        self::assertSame('data:image/png;base64,iVBORw0KGgo=', $image->getSource('data:image/png;base64,iVBORw0KGgo='));
        self::assertNull($image->getSource('javascript:alert(1)'));
        self::assertNull($image->getSource("java\tscript:alert(1)"));
        self::assertNull($image->getSource('data:text/html,x'));
        self::assertNull(ImageField::create('picture')->setBasePath('javascript:')->getSource('alert(1)'));
        self::assertNull($image->setLightbox()->getLightboxHref('data:image/png;base64,iVBORw0KGgo='), 'data URLs are never links');
    }

    public function testRawSvgMustBeAllowed(): void
    {
        self::assertFalse(IconField::create('icon')->isSvg('<svg></svg>'));
        self::assertTrue(IconField::create('icon')->setSvgAllowed()->isSvg('<svg></svg>'));
        self::assertFalse(IconField::create('icon')->setSvgAllowed()->isSvg('ti ti-star'));
    }

    public function testSvgIconsAreSanitized(): void
    {
        $icon = IconField::create('icon')->setSvgAllowed();

        self::assertSame('<svg viewBox="0 0 24 24"><path d="M0 0"/></svg>', $icon->getSvg('<svg viewBox="0 0 24 24" onload="alert(1)"><script>alert(1)</script><path d="M0 0"/></svg>'));
        self::assertSame('', $icon->getSvg('<svg><path></svg>'), 'invalid SVG renders nothing');
        self::assertSame('', IconField::create('icon')->getSvg('<svg/>'), 'SVG not allowed');
    }
}
