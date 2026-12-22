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

namespace App\Controller;

use App\Repository\BookRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * A plain Symfony controller rendering a full admin page without any Twig Hooks configuration:
 * its template only extends "@SyliusAdminUi/layout.html.twig" and fills its blocks.
 */
final class LibraryStatisticsController extends AbstractController
{
    public function __construct(private readonly BookRepository $bookRepository)
    {
    }

    #[Route('/admin/library/statistics', name: 'app_admin_library_statistics', methods: ['GET'], defaults: ['template' => 'library/statistics.html.twig'])]
    #[Route('/admin/library/statistics/print', name: 'app_admin_library_statistics_print', methods: ['GET'], defaults: ['template' => 'library/statistics/print.html.twig'])]
    public function __invoke(string $template): Response
    {
        return $this->render($template, [
            'books_count' => $this->bookRepository->count([]),
            'books_count_by_category' => $this->bookRepository->countByCategory(),
        ]);
    }
}
