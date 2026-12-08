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

namespace Sylius\ShowUi\Renderer;

use Sylius\ShowUi\Accessor\ValueAccessorInterface;
use Sylius\ShowUi\Model\ElementInterface;
use Sylius\ShowUi\Model\FieldInterface;
use Sylius\ShowUi\Model\Layout\Template;
use Twig\Environment;
use Twig\Markup;

final class TwigShowRenderer implements ShowRendererInterface
{
    public function __construct(
        private readonly Environment $twig,
        private readonly TemplateResolverInterface $templateResolver,
        private readonly ValueAccessorInterface $valueAccessor,
    ) {
    }

    public function render(ElementInterface $element, mixed $resource, array $options = []): string
    {
        if (!$element->isEnabled()) {
            return '';
        }

        $context = [
            'element' => $element,
            'resource' => $resource,
            'options' => $options,
        ];

        if ($element instanceof Template) {
            $context = array_merge($element->getContext(), $context);
        }

        if (!$element instanceof FieldInterface) {
            return $this->twig->render($this->templateResolver->resolve($element), $context);
        }

        $value = $this->valueAccessor->getValue($resource, $element->getPath());
        $context['field'] = $element;
        $context['value'] = $value;

        // The field template only renders a value: the empty state is the same for every field of a theme.
        $template = $element->isEmpty($value)
            ? $this->templateResolver->getTemplate(TemplateResolver::EMPTY)
            : $this->templateResolver->resolve($element);

        $content = $this->twig->render($template, $context);

        if (false === ($options['render_label'] ?? true) || false === $element->getLabel()) {
            // Without the row, the field attributes would be lost: they go on a wrapper instead.
            return [] === $element->getAttributes()
                ? $content
                : sprintf('<div%s>%s</div>', HtmlAttributes::render($element), $content);
        }

        return $this->twig->render($this->templateResolver->getFieldRowTemplate(), array_merge($context, [
            'content' => new Markup($content, $this->twig->getCharset()),
        ]));
    }
}
