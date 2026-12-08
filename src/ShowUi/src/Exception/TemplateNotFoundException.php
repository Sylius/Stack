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

namespace Sylius\ShowUi\Exception;

use Sylius\ShowUi\Model\ElementInterface;

final class TemplateNotFoundException extends \RuntimeException implements ExceptionInterface
{
    public static function forElement(ElementInterface $element): self
    {
        return new self(sprintf(
            'No template configured for element "%s" of type "%s". Call setTemplate() on the element or configure "sylius_show_ui.templates.%s".',
            $element->getName(),
            $element->getType(),
            $element->getType(),
        ));
    }

    public static function forType(string $type): self
    {
        return new self(sprintf('No template configured for type "%s". Configure "sylius_show_ui.templates.%s".', $type, $type));
    }
}
