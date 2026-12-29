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

namespace Tests\Sylius\AdminUi\Functional\Twig\Extension;

use Sylius\AdminUi\Twig\Extension\CsrfProtectionExtension;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class CsrfProtectionExtensionTest extends KernelTestCase
{
    public function testItTellsCsrfProtectionIsEnabledInTheApplication(): void
    {
        /** @var CsrfProtectionExtension $extension */
        $extension = self::getContainer()->get('sylius_admin_ui.twig.extension.csrf_protection');

        $this->assertTrue($extension->isCsrfProtectionEnabled());
    }

    public function testItTellsCsrfProtectionIsEnabledWithACsrfTokenManager(): void
    {
        $extension = new CsrfProtectionExtension($this->createStub(CsrfTokenManagerInterface::class));

        $this->assertTrue($extension->isCsrfProtectionEnabled());
    }

    public function testItTellsCsrfProtectionIsDisabledWithoutCsrfTokenManager(): void
    {
        $this->assertFalse((new CsrfProtectionExtension())->isCsrfProtectionEnabled());
    }
}
