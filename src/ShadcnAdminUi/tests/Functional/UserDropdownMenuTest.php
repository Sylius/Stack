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

namespace Tests\Sylius\ShadcnAdminUi\Functional;

use Sylius\ShadcnAdminUi\Twig\Component\UserDropdownComponent;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;
use Symfony\UX\TwigComponent\ComponentFactory;
use Symfony\UX\TwigComponent\ComponentRenderer;

final class UserDropdownMenuTest extends KernelTestCase
{
    public function testItRendersTheAttributesOfTheMenuItems(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $tokenStorage = $container->get('security.token_storage');
        $tokenStorage->setToken(new UsernamePasswordToken(new InMemoryUser('jane@example.com', null), 'main'));
        $component = new class([], $tokenStorage, $container->get('router')) extends UserDropdownComponent {
            #[ExposeInTemplate(name: 'menu_items')]
            public function getMenuItems(): array
            {
                return [
                    ['title' => 'Documentation', 'url' => 'https://docs.example.com', 'attr' => ['target' => '_blank', 'rel' => 'noopener', 'title' => null, 'as' => 'button', 'class' => 'other', 'href' => '/other']],
                    ['title' => 'Slack', 'url' => 'https://slack.example.com', 'attr' => null],
                ];
            }
        };
        /** @var ComponentFactory $componentFactory */
        $componentFactory = $container->get('ux.twig_component.component_factory');
        /** @var ComponentRenderer $componentRenderer */
        $componentRenderer = $container->get('ux.twig_component.component_renderer');

        try {
            $crawler = new Crawler($componentRenderer->render($componentFactory->mountFromObject(
                $component,
                [],
                $componentFactory->metadataFor('sylius_shadcn_admin_ui:navbar:user_dropdown'),
            )));
        } finally {
            $tokenStorage->setToken(null);
        }

        $documentation = $crawler->filter('a[role="menuitem"][href="https://docs.example.com"]');
        self::assertSame('_blank', $documentation->attr('target'));
        self::assertSame('noopener', $documentation->attr('rel'));
        self::assertNull($documentation->attr('title'));
        self::assertStringNotContainsString('other', (string) $documentation->attr('class'));
        self::assertCount(1, $crawler->filter('a[role="menuitem"][href="https://slack.example.com"]'));
    }
}
