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

final class EmptyStringResourceTest extends WebTestCase
{
    public function testItKeepsAResourceWhoseStringRepresentationIsEmpty(): void
    {
        $client = self::createClient();
        $client->request('GET', '/books/untitled/edit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.breadcrumb-item.active', 'untitled');
        $this->assertSelectorTextSame('[data-test-form-resource]', 'untitled');
    }
}
