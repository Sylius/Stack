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

namespace TestApplication\Sylius\ShowUi\Enum;

/**
 * Categories of the demo books, shared with the demo applications of the other packages.
 */
enum BookCategory: string
{
    case FICTION = 'fiction';
    case MYSTERY = 'mystery';
    case SCIENCE_FICTION = 'science-fiction';
    case FANTASY = 'fantasy';
    case HISTORY = 'history';
    case TECHNOLOGY = 'technology';
}
