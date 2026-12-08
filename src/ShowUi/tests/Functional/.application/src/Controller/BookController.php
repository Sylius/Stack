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
use TestApplication\Sylius\ShowUi\Entity\Book;
use TestApplication\Sylius\ShowUi\Entity\Edition;
use TestApplication\Sylius\ShowUi\Enum\BookCategory;
use TestApplication\Sylius\ShowUi\Kernel;

final class BookController extends AbstractController
{
    /** Icon of the book in the icon set of each theme: Tabler Icons webfont classes or UX Icons names. */
    private const ICONS = ['bootstrap' => 'ti ti-book', 'shadcn' => 'lucide:book'];

    private const LOGO = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>';

    #[Route('/', name: 'app_book_show')]
    public function __invoke(Request $request): Response
    {
        /** @var string $theme */
        $theme = $this->getParameter('app.theme');

        // In-memory book, with the values of the demo applications of the other packages: no database needed.
        $book = (new Book())
            ->setId(1)
            ->setTitle('Dune')
            ->setAuthor((new Author())->setName('Frank Herbert'))
            ->setCategory(BookCategory::SCIENCE_FICTION)
            ->setAvailable(true)
            ->setSummary("Sur la planète désertique Arrakis, Paul Atréides découvre son destin.\nPremier tome du cycle de Dune.")
            ->setPrice(9.99)
            ->setStock(1234)
            ->setPublishedAt(new \DateTimeImmutable('1965-08-01'))
            ->setUpdatedAt(new \DateTimeImmutable('-2 hours'))
            ->setStatus('published')
            ->setProgress(85)
            ->setCoverImage('https://placehold.co/400x600/png?text=Dune')
            ->setTags(['Classic', 'Space opera', 'Best seller'])
            ->setWebsiteUrl('https://example.com')
            ->setIcon(self::ICONS[$theme])
            ->setLogo(self::LOGO)
        ;

        foreach (['Pocket edition', 'Collector edition'] as $name) {
            $book->addEdition((new Edition())->setName($name));
        }

        return $this->render('book/show.html.twig', [
            'book' => $book,
            'themes' => $this->getThemeUrls($request, $theme),
        ]);
    }

    /**
     * @return array<string, string> theme => URL of the current page in this theme
     */
    private function getThemeUrls(Request $request, string $currentTheme): array
    {
        $path = substr($request->getPathInfo(), \strlen(Kernel::getPathPrefix($currentTheme)));
        $urls = [];

        foreach (Kernel::THEMES as $theme) {
            $urls[$theme] = $request->getBasePath() . Kernel::getPathPrefix($theme) . $path;
        }

        return $urls;
    }
}
