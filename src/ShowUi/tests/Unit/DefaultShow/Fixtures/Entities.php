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

namespace Tests\Sylius\ShowUi\Unit\DefaultShow\Fixtures;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\MappedSuperclass]
abstract class TimestampedEntity
{
    #[ORM\Column]
    protected ?\DateTimeImmutable $createdAt = null;
}

#[ORM\Embeddable]
class Address
{
    #[ORM\Column]
    public string $street = '';
}

#[ORM\Entity]
class Publisher
{
    #[ORM\Id, ORM\Column, ORM\GeneratedValue]
    public ?int $id = null;
}

#[ORM\Entity]
class Category implements \Stringable
{
    #[ORM\Id, ORM\Column, ORM\GeneratedValue]
    public ?int $id = null;

    public function __toString(): string
    {
        return 'category';
    }
}

#[ORM\Entity]
class Tag
{
    #[ORM\Id, ORM\Column, ORM\GeneratedValue]
    public ?int $id = null;
}

#[ORM\Entity]
class Book extends TimestampedEntity
{
    #[ORM\Id, ORM\Column, ORM\GeneratedValue]
    public ?int $id = null;

    #[ORM\Column]
    public string $title = '';

    #[ORM\ManyToOne]
    public ?Category $category = null;

    #[ORM\ManyToOne]
    public ?Publisher $publisher = null;

    /** @var Collection<int, Tag> */
    #[ORM\ManyToMany(targetEntity: Tag::class)]
    public Collection $tags;

    #[ORM\Embedded]
    public Address $address;

    #[ORM\Column]
    public string $apiToken = '';

    #[ORM\Column]
    public string $plainPassword = '';

    #[ORM\Column]
    public string $secretary = '';

    #[ORM\Column]
    public bool $enabled = true;

    public string $unmapped = '';

    public function __construct()
    {
        $this->tags = new ArrayCollection();
        $this->address = new Address();
    }
}
