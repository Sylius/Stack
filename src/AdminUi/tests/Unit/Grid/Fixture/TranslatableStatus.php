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

namespace Tests\Sylius\AdminUi\Unit\Grid\Fixture;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum TranslatableStatus: string implements TranslatableInterface
{
    case New = 'new';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return 'translatable:' . $this->value;
    }
}
