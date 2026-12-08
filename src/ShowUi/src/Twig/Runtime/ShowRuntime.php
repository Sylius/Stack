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

namespace Sylius\ShowUi\Twig\Runtime;

use Sylius\ShowUi\Accessor\ValueAccessorInterface;
use Sylius\ShowUi\Factory\ShowFactoryInterface;
use Sylius\ShowUi\Model\ElementInterface;
use Sylius\ShowUi\Model\Field\AssociationField;
use Sylius\ShowUi\Model\Value;
use Sylius\ShowUi\Renderer\HtmlAttributes;
use Sylius\ShowUi\Renderer\LabelGenerator;
use Sylius\ShowUi\Renderer\ShowRendererInterface;
use Sylius\ShowUi\Renderer\TemplateResolverInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\RuntimeExtensionInterface;

final class ShowRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly ShowFactoryInterface $showFactory,
        private readonly ShowRendererInterface $renderer,
        private readonly ValueAccessorInterface $valueAccessor,
        private readonly LabelGenerator $labelGenerator,
        private readonly TemplateResolverInterface $templateResolver,
        private readonly ?UrlGeneratorInterface $urlGenerator = null,
    ) {
    }

    /**
     * {{ sylius_show_ui(resource) }} or {{ sylius_show_ui(resource, 'app_product') }}.
     *
     * @param array<string, mixed> $options
     */
    public function renderShow(object $resource, ?string $name = null, array $options = []): string
    {
        return $this->renderer->render($this->showFactory->create($resource, $name), $resource, $options);
    }

    public function hasShow(mixed $resource, ?string $name = null): bool
    {
        return \is_object($resource) && $this->showFactory->supports($resource, $name);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function renderElement(ElementInterface $element, mixed $resource, array $options = []): string
    {
        return $this->renderer->render($element, $resource, $options);
    }

    public function getValue(mixed $resource, string $path): mixed
    {
        return $this->valueAccessor->getValue($resource, $path);
    }

    public function getLabel(ElementInterface $element): string
    {
        return $this->labelGenerator->generate($element);
    }

    /**
     * Link to an associated object, generated from the route of the field: null without route or object.
     * Only fields with a route need symfony/routing.
     */
    public function getAssociationHref(AssociationField $field, mixed $item): ?string
    {
        $route = $field->getRoute();

        if (null === $route || !\is_object($item)) {
            return null;
        }

        if (null === $this->urlGenerator) {
            throw new \LogicException(sprintf('The association field "%s" links to the "%s" route: install symfony/routing (composer require symfony/routing) to generate it.', $field->getName(), $route));
        }

        $parameters = [];
        foreach ($field->getRouteParameters() as $parameter => $path) {
            $parameters[$parameter] = $this->valueAccessor->getValue($item, $path);
        }

        return $this->urlGenerator->generate($route, $parameters);
    }

    /**
     * Template configured for a type, in the current theme: {% include sylius_show_ui_template('twig_hooks') %}.
     */
    public function getTemplate(string $type): string
    {
        return $this->templateResolver->getTemplate($type);
    }

    /**
     * Renders the HTML attributes of an element, merged with default ones (classes are concatenated).
     *
     * @param array<string, mixed> $defaults
     */
    public function renderAttributes(ElementInterface $element, array $defaults = []): string
    {
        return HtmlAttributes::render($element, $defaults);
    }

    /**
     * Converts any value to a displayable string: enums, dates, booleans, iterables and stringable objects are supported.
     */
    public function stringify(mixed $value, string $separator = ', '): string
    {
        return Value::toString($value, $separator);
    }
}
