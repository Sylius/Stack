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

namespace Sylius\AdminUi\Twig\Extension;

use Sylius\AdminUi\Grid\CriterionFormatter;
use Sylius\AdminUi\Grid\GridPage;
use Sylius\Component\Grid\Definition\Filter;
use Sylius\Component\Grid\Definition\Grid;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Lists the criteria of the current request that filter the grid, each with a link removing it.
 *
 * A multiple criterion (criteria[author][]=1&criteria[author][]=2) gives one item per value. Criteria of unknown or
 * disabled filters are ignored: the grid ignores them too.
 *
 * Always registered, as the admin UIs hook its templates statically: it lists nothing while
 * "sylius_admin_ui.active_filters" is disabled.
 */
final class ActiveFiltersExtension extends AbstractExtension
{
    public function __construct(
        private readonly CriterionFormatter $formatter,
        private readonly TranslatorInterface $translator,
        private readonly GridPage $page,
        private readonly bool $enabled = true,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('sylius_admin_ui_active_filters', [$this, 'getActiveFilters']),
        ];
    }

    /**
     * @return array{filters: list<array{name: string, label: string, value: string, remove_url: string}>, clear_url: string}|null null when no criterion filters the grid
     */
    public function getActiveFilters(?Grid $grid): ?array
    {
        if (!$this->enabled || null === $grid) {
            return null;
        }

        $criteria = $this->page->criteria();

        if (null === $criteria) {
            return null;
        }

        $items = [];

        foreach ($grid->getEnabledFilters() as $filter) {
            $name = $filter->getName();

            if (!\array_key_exists($name, $criteria)) {
                continue;
            }

            $criterion = $criteria[$name];
            $multiple = self::isMultiple($criterion);

            foreach ($multiple ? $criterion : [$criterion] as $index => $value) {
                $text = $this->formatter->format($filter, $value, $this->translator->getLocale());

                if (null === $text) {
                    continue;
                }

                $items[] = [
                    'name' => $name,
                    'label' => $this->label($filter),
                    'value' => $text,
                    'remove_url' => $this->page->url(self::without($criteria, $name, $multiple ? $index : null)),
                ];
            }
        }

        if ([] === $items) {
            return null;
        }

        return [
            'filters' => $items,
            'clear_url' => $this->page->url([]),
        ];
    }

    /**
     * The translated label of the filter (its name by default), or its humanized name when the label is hidden
     * (false): "createdAt" gives "Created at", like the label of a form field.
     */
    private function label(Filter $filter): string
    {
        $label = $filter->getLabel();

        if (\is_string($label) && '' !== $label) {
            return $this->translator->trans($label);
        }

        return ucfirst(strtolower(trim((string) preg_replace(['/([A-Z])/', '/[_\s]+/'], ['_$1', ' '], $filter->getName()))));
    }

    /**
     * Whether the criterion is a list of values (multiple entity, enum or select filter), each removable on its own.
     *
     * @phpstan-assert-if-true list<mixed> $criterion
     */
    private static function isMultiple(mixed $criterion): bool
    {
        return \is_array($criterion) && [] !== $criterion && array_is_list($criterion) &&
            [] === array_filter($criterion, static fn (mixed $value): bool => !\is_scalar($value));
    }

    /**
     * The criteria without the filter, or without one value of its multiple criterion.
     *
     * @param array<string, mixed> $criteria
     *
     * @return array<string, mixed>
     */
    private static function without(array $criteria, string $name, ?int $index): array
    {
        if (null !== $index && \is_array($criteria[$name])) {
            $values = $criteria[$name];
            unset($values[$index]);

            if ([] !== $values) {
                $criteria[$name] = array_values($values);

                return $criteria;
            }
        }

        unset($criteria[$name]);

        return $criteria;
    }
}
