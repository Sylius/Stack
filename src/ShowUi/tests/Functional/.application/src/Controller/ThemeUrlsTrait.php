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

namespace TestApplication\Sylius\ShowUi\Controller;

use Symfony\Component\HttpFoundation\Request;
use TestApplication\Sylius\ShowUi\Kernel;

trait ThemeUrlsTrait
{
    /**
     * @return array<string, string> theme => URL of the current page in this theme
     */
    private function getThemeUrls(Request $request, string $currentTheme): array
    {
        $path = substr($request->getPathInfo(), \strlen(Kernel::getPathPrefix($currentTheme)));
        $urls = [];

        foreach (Kernel::THEMES as $theme) {
            $urls[$theme] = $request->getBasePath() . Kernel::getPathPrefix($theme) . $path;
        }

        return $urls;
    }
}
