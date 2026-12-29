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

namespace Tests\Sylius\BootstrapAdminUi\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class FormWithoutCsrfProtectionTest extends WebTestCase
{
    public function testFormWithoutCsrfProtectionIsRendered(): void
    {
        $client = self::createClient();
        $client->request('GET', '/books/new-without-csrf');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form input[name="book_resource[name]"]');
        $this->assertSelectorNotExists('form input[name="book_resource[_token]"]');
    }
}
