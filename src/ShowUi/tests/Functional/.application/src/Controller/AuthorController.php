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

namespace TestApplication\Sylius\ShowUi\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use TestApplication\Sylius\ShowUi\Entity\Author;
use TestApplication\Sylius\ShowUi\Enum\BookCategory;

/**
 * Show page of an entity without show definition: rendered by the default show.
 */
final class AuthorController extends AbstractController
{
    use ThemeUrlsTrait;

    #[Route('/authors/{id}', name: 'app_author_show')]
    public function __invoke(Request $request): Response
    {
        /** @var string $theme */
        $theme = $this->getParameter('app.theme');

        $author = self::createAuthor();

        return $this->render('author/show.html.twig', [
            'author' => $author,
            'themes' => $this->getThemeUrls($request, $theme),
        ]);
    }

    /**
     * In-memory author, shared with the book page: no database needed.
     */
    public static function createAuthor(): Author
    {
        return (new Author())
            ->setId(1)
            ->setName('Frank Herbert')
            ->setBiography("American science fiction author.\nBest known for the Dune saga.")
            ->setBornOn(new \DateTimeImmutable('1920-10-08'))
            ->setFavoriteCategory(BookCategory::SCIENCE_FICTION)
            ->setActive(false)
            ->setApiToken('do-not-display-me')
        ;
    }
}
