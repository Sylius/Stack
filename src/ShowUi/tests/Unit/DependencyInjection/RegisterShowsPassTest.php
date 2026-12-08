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

namespace Tests\Sylius\ShowUi\Unit\DependencyInjection;

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractCompilerPassTestCase;
use Sylius\ShowUi\Exception\InvalidShowException;
use Sylius\ShowUi\Registry\ShowRegistry;
use Sylius\ShowUi\Symfony\DependencyInjection\Compiler\RegisterShowsPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * @internal
 */
final class RegisterShowsPassTest extends AbstractCompilerPassTestCase
{
    public function testItRegistersShowsSortedByPriority(): void
    {
        $this->setDefinition('sylius_show_ui.registry', new Definition(ShowRegistry::class));
        $this->setDefinition('app.low', (new Definition(\stdClass::class))->addTag('sylius_show_ui.show', ['name' => 'low', 'resource_class' => 'App\Book', 'priority' => -5]));
        $this->setDefinition('app.default', (new Definition(\stdClass::class))->addTag('sylius_show_ui.show', ['resource_class' => 'App\Book']));
        $this->setDefinition('app.high', (new Definition(\stdClass::class))->addTag('sylius_show_ui.show', ['name' => 'high', 'resource_class' => 'App\Book', 'priority' => 10]));

        $this->compile();

        $this->assertContainerBuilderHasServiceDefinitionWithArgument('sylius_show_ui.registry', '$resourceClasses', [
            'high' => 'App\Book',
            'app.default' => 'App\Book',
            'low' => 'App\Book',
        ]);
    }

    public function testItRejectsDuplicatedNames(): void
    {
        $this->setDefinition('sylius_show_ui.registry', new Definition(ShowRegistry::class));
        $this->setDefinition('app.a', (new Definition(\stdClass::class))->addTag('sylius_show_ui.show', ['name' => 'book', 'resource_class' => 'App\Book']));
        $this->setDefinition('app.b', (new Definition(\stdClass::class))->addTag('sylius_show_ui.show', ['name' => 'book', 'resource_class' => 'App\Book']));

        $this->expectException(InvalidShowException::class);

        $this->compile();
    }

    public function testItRequiresAResourceClass(): void
    {
        $this->setDefinition('sylius_show_ui.registry', new Definition(ShowRegistry::class));
        $this->setDefinition('app.a', (new Definition(\stdClass::class))->addTag('sylius_show_ui.show', ['name' => 'book']));

        $this->expectException(InvalidShowException::class);

        $this->compile();
    }

    protected function registerCompilerPass(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new RegisterShowsPass());
    }
}
