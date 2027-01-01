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

namespace TestApplication\Sylius\ShowUi\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use TestApplication\Sylius\ShowUi\Enum\BookCategory;

/**
 * Has no show definition: its page is the default show (see config/packages/sylius_show_ui.yaml).
 */
#[ORM\Entity]
class Author
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $biography = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $bornOn = null;

    #[ORM\Column(nullable: true, enumType: BookCategory::class)]
    private ?BookCategory $favoriteCategory = null;

    #[ORM\Column]
    private bool $active = true;

    /** Skipped by the default show, like any property named like a secret. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $apiToken = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getBiography(): ?string
    {
        return $this->biography;
    }

    public function setBiography(?string $biography): self
    {
        $this->biography = $biography;

        return $this;
    }

    public function getBornOn(): ?\DateTimeImmutable
    {
        return $this->bornOn;
    }

    public function setBornOn(?\DateTimeImmutable $bornOn): self
    {
        $this->bornOn = $bornOn;

        return $this;
    }

    public function getFavoriteCategory(): ?BookCategory
    {
        return $this->favoriteCategory;
    }

    public function setFavoriteCategory(?BookCategory $favoriteCategory): self
    {
        $this->favoriteCategory = $favoriteCategory;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): self
    {
        $this->active = $active;

        return $this;
    }

    public function getApiToken(): ?string
    {
        return $this->apiToken;
    }

    public function setApiToken(?string $apiToken): self
    {
        $this->apiToken = $apiToken;

        return $this;
    }
}
