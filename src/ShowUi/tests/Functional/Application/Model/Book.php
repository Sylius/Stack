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

namespace Tests\Sylius\ShowUi\Functional\Application\Model;

class Book
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        public string $title,
        public bool $available,
        public int $pages,
        public Status $status,
        public \DateTimeImmutable $publishedAt,
        public ?Author $author = null,
        public array $tags = [],
        public ?string $coverImage = null,
        public ?string $isbn = null,
    ) {
    }
}
