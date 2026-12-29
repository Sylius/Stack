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

use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class CsrfProtectionExtension extends AbstractExtension
{
    public function __construct(
        private readonly ?CsrfTokenManagerInterface $csrfTokenManager = null,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('sylius_admin_ui_csrf_protection_enabled', [$this, 'isCsrfProtectionEnabled']),
        ];
    }

    public function isCsrfProtectionEnabled(): bool
    {
        return null !== $this->csrfTokenManager;
    }
}
