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

use Sylius\ShowUi\Model\ElementInterface;
use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Generates the label of elements without an explicit one, like the default resource form does: the
 * "<prefix><snake_cased_name>" translation key when it exists, else the humanized name ("publishedAt" becomes
 * "Published at").
 */
final class LabelGenerator
{
    public function __construct(
        private readonly string $prefix = 'app.ui.',
        private readonly ?TranslatorInterface $translator = null,
    ) {
    }

    public function generate(ElementInterface $element): string
    {
        $label = $element->getLabel();

        if (false === $label) {
            return '';
        }

        if (null !== $label) {
            return $label;
        }

        $name = str_replace(['.', '-', ' '], '_', $element->getName());
        $name = strtolower((string) preg_replace('/(?<=[a-z0-9])([A-Z])/', '_$1', $name));
        $key = $this->prefix . $name;

        if ($this->translator instanceof TranslatorBagInterface && $this->translator->getCatalogue()->has($key, $element->getTranslationDomain() ?? 'messages')) {
            return $key;
        }

        return ucfirst(trim((string) preg_replace('/_+/', ' ', $name)));
    }
}
