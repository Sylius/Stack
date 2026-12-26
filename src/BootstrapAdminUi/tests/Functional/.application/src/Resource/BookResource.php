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

namespace TestApplication\Sylius\BootstrapAdminUi\Resource;

use Sylius\Resource\Metadata\AsResource;
use Sylius\Resource\Metadata\Create;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\Model\ResourceInterface;
use TestApplication\Sylius\BootstrapAdminUi\Form\BookResourceType;
use TestApplication\Sylius\BootstrapAdminUi\Grid\BookGrid;
use TestApplication\Sylius\BootstrapAdminUi\State\Provider\BookItemProvider;

#[AsResource(
    formType: BookResourceType::class,
    templatesDir: '@SyliusAdminUi/crud',
    driver: false,
    operations: [
        new Index(grid: BookGrid::class),
        new Create(factory: [self::class, 'withGeneratedId']),
        new Create(path: 'books/new-without-csrf', routeName: 'app_book_create_without_csrf', factory: [self::class, 'withGeneratedId'], formOptions: ['csrf_protection' => false]),
        new Update(provider: BookItemProvider::class),
    ],
)]
final class BookResource implements ResourceInterface
{
    public function __construct(
        public ?string $id = null,
        public ?string $name = null,
    ) {
    }

    public static function withGeneratedId(): self
    {
        return new self(bin2hex(random_bytes(8)));
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }

    public function getId(): ?string
    {
        return $this->id;
    }
}
