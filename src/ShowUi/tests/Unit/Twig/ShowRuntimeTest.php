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

namespace Tests\Sylius\ShowUi\Unit\Twig;

use PHPUnit\Framework\TestCase;
use Sylius\ShowUi\Accessor\ValueAccessor;
use Sylius\ShowUi\Factory\ShowFactoryInterface;
use Sylius\ShowUi\Model\Field\AssociationField;
use Sylius\ShowUi\Model\Layout\Card;
use Sylius\ShowUi\Renderer\LabelGenerator;
use Sylius\ShowUi\Renderer\ShowRendererInterface;
use Sylius\ShowUi\Renderer\TemplateResolver;
use Sylius\ShowUi\Twig\Runtime\ShowRuntime;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @internal
 */
final class ShowRuntimeTest extends TestCase
{
    private ShowRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new ShowRuntime(
            $this->createStub(ShowFactoryInterface::class),
            $this->createStub(ShowRendererInterface::class),
            new ValueAccessor(),
            new LabelGenerator(),
            new TemplateResolver([]),
        );
    }

    public function testRenderAttributesMergesClassesAndEscapesValues(): void
    {
        $card = Card::create('card')
            ->addClass('shadow')
            ->setAttribute('data-title', '"quoted" <b>')
            ->setAttribute('hidden', true)
            ->setAttribute('data-skip', false)
        ;

        self::assertSame(
            ' class="card mb-3 shadow" id="main" data-title="&quot;quoted&quot; &lt;b&gt;" hidden',
            $this->runtime->renderAttributes($card, ['class' => 'card mb-3', 'id' => 'main']),
        );
    }

    public function testStringify(): void
    {
        self::assertSame('', $this->runtime->stringify(null));
        self::assertSame('42', $this->runtime->stringify(42));
        self::assertSame('draft', $this->runtime->stringify(RuntimeStatus::Draft));
        self::assertSame('Pending', $this->runtime->stringify(RuntimePureStatus::Pending));
        self::assertSame('a, b', $this->runtime->stringify(new \ArrayIterator(['a', 'b'])));
        self::assertSame('2024-01-02T00:00:00+00:00', $this->runtime->stringify(new \DateTimeImmutable('2024-01-02', new \DateTimeZone('UTC'))));
        self::assertSame('stdClass', $this->runtime->stringify(new \stdClass()));
    }

    public function testHasShowRejectsNonObjects(): void
    {
        self::assertFalse($this->runtime->hasShow(null));
        self::assertFalse($this->runtime->hasShow(['array']));
    }

    public function testAssociationHrefIsGeneratedFromTheRouteAndTheItem(): void
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->expects(self::once())
            ->method('generate')
            ->with('app_author_show', ['id' => 7, 'slug' => 'robert'])
            ->willReturn('/authors/7/robert')
        ;
        $runtime = $this->createRuntime($urlGenerator);
        $field = AssociationField::create('author')->setRoute('app_author_show', ['id' => 'id', 'slug' => 'slug']);

        self::assertSame('/authors/7/robert', $runtime->getAssociationHref($field, (object) ['id' => 7, 'slug' => 'robert']));
    }

    public function testAssociationHrefIsNullWithoutRouteOrItem(): void
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->expects(self::never())->method('generate');
        $runtime = $this->createRuntime($urlGenerator);

        self::assertNull($runtime->getAssociationHref(AssociationField::create('author'), (object) ['id' => 7]));
        self::assertNull($runtime->getAssociationHref(AssociationField::create('author')->setRoute('app_author_show'), null));
    }

    public function testAssociationHrefWithoutRouterNeedsARoute(): void
    {
        self::assertNull($this->runtime->getAssociationHref(AssociationField::create('author'), (object) ['id' => 7]), 'no router needed without route');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('symfony/routing');

        $this->runtime->getAssociationHref(AssociationField::create('author')->setRoute('app_author_show'), (object) ['id' => 7]);
    }

    private function createRuntime(?UrlGeneratorInterface $urlGenerator): ShowRuntime
    {
        return new ShowRuntime(
            $this->createStub(ShowFactoryInterface::class),
            $this->createStub(ShowRendererInterface::class),
            new ValueAccessor(),
            new LabelGenerator(),
            new TemplateResolver([]),
            $urlGenerator,
        );
    }
}

enum RuntimeStatus: string
{
    case Draft = 'draft';
}

enum RuntimePureStatus
{
    case Pending;
}
