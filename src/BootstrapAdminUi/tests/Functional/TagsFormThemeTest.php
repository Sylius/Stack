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

namespace Tests\Sylius\BootstrapAdminUi\Functional;

use Sylius\AdminUi\Symfony\Form\Type\TagsType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Twig\Environment;

final class TagsFormThemeTest extends KernelTestCase
{
    private const CONTROLLER = 'tags';

    public function testItRendersTheTagsWidget(): void
    {
        $crawler = $this->renderRow(['tags' => ['classic', 'desert']], ['tag_pattern' => '[a-z]+', 'input_type' => 'email']);

        $widget = $crawler->filter('[data-test-tags]');
        self::assertCount(1, $widget);
        self::assertSame(self::CONTROLLER, $widget->attr('data-controller'));
        self::assertSame('[a-z]+', $widget->attr('data-' . self::CONTROLLER . '-tag-pattern-value'));
        self::assertSame('[,;\n]+', $widget->attr('data-' . self::CONTROLLER . '-split-pattern-value'));
        self::assertSame('true', $widget->attr('data-' . self::CONTROLLER . '-unique-value'));
        self::assertSame('d-none', $widget->attr('data-' . self::CONTROLLER . '-hidden-class'));
        // The test application loads no translations: only check the labels are there.
        self::assertSame('sylius.ui.remove_tag', $widget->attr('data-' . self::CONTROLLER . '-remove-label-value'));

        // The hidden input carries the submitted value: the JSON list.
        $value = $widget->filter('input[type="hidden"][name="book[tags]"]');
        self::assertSame('["classic","desert"]', $value->attr('value'));
        self::assertSame('value', $value->attr('data-' . self::CONTROLLER . '-target'));

        $tags = $widget->filter('[data-' . self::CONTROLLER . '-target="list"] > [data-' . self::CONTROLLER . '-target="tag"]');
        self::assertSame(['classic', 'desert'], $tags->each(static fn (Crawler $tag): ?string => $tag->attr('data-tag')));
        self::assertSame(self::CONTROLLER . '#remove', $tags->first()->filter('button')->attr('data-action'));
        self::assertSame('sylius.ui.remove_tag', $tags->first()->filter('button')->attr('aria-label'));

        // The label targets the input typing the next tag, and the controller clones its tags from the template.
        $entry = $widget->filter('input[data-tags-entry]');
        self::assertSame('book_tags', $entry->attr('id'));
        self::assertSame('email', $entry->attr('type'));
        self::assertNull($entry->attr('name'));
        self::assertSame('book_tags', $crawler->filter('label')->attr('for'));
        self::assertCount(1, $widget->filter('template[data-' . self::CONTROLLER . '-target="template"] [data-tag=""]'));
        self::assertCount(1, $crawler->filter('[data-' . self::CONTROLLER . '-target="error"]'));
    }

    public function testATagPatternIsOptional(): void
    {
        $widget = $this->renderRow(['tags' => []])->filter('[data-test-tags]');

        self::assertNull($widget->attr('data-' . self::CONTROLLER . '-tag-pattern-value'));
        self::assertCount(0, $widget->filter('[data-' . self::CONTROLLER . '-target="list"] > *'));
        self::assertSame('[]', $widget->filter('input[type="hidden"]')->attr('value'));
    }

    /**
     * @param array{tags: list<string>} $data
     * @param array<string, mixed> $options
     */
    private function renderRow(array $data, array $options = []): Crawler
    {
        /** @var FormFactoryInterface $formFactory */
        $formFactory = self::getContainer()->get('form.factory');
        $form = $formFactory->createNamedBuilder('book', FormType::class, $data, ['csrf_protection' => false])
            ->add('tags', TagsType::class, $options)
            ->getForm()
        ;

        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');
        $html = $twig->createTemplate(<<<'TWIG'
            {% form_theme form '@SyliusBootstrapAdminUi/shared/form_theme.html.twig' %}
            {{ form_row(form.tags) }}
            TWIG)->render(['form' => $form->createView()]);

        return new Crawler($html);
    }
}
