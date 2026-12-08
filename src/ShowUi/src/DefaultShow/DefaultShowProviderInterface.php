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

namespace Sylius\ShowUi\DefaultShow;

use Sylius\ShowUi\Builder\ShowBuilder;

/**
 * Builds a show for resources without show definition (#[AsShow]), when "sylius_show_ui.default_show" is enabled.
 *
 * @experimental The properties listed by the default show may follow the rules shared with the default grid and the
 *               default resource form: this API can change in a minor version until then.
 */
interface DefaultShowProviderInterface
{
    /**
     * @param class-string $resourceClass
     */
    public function supports(string $resourceClass): bool;

    /**
     * Returns a show whose fields are auto fields: their type is guessed afterwards, like in show definitions.
     *
     * @param class-string $resourceClass
     */
    public function provide(string $resourceClass): ShowBuilder;
}
