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

namespace Sylius\ShowUi\Model\Layout;

use Sylius\ShowUi\Model\AbstractElement;

/**
 * Renders a Sylius Twig Hook (requires sylius/twig-hooks). Hookables receive "resource" and "element" in their context.
 */
class Hook extends AbstractElement
{
    public function getType(): string
    {
        return 'hook';
    }

    public function setHookName(string $hookName): static
    {
        return $this->setOption('hook', $hookName);
    }

    /**
     * Defaults to the element name.
     */
    public function getHookName(): string
    {
        $hook = $this->getOption('hook');

        return \is_string($hook) && '' !== $hook ? $hook : $this->getName();
    }
}
