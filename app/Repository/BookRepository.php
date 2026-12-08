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

namespace App\Repository;

use App\Entity\Book;
use App\Enum\BookCategory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\ResourceRepositoryTrait;
use Sylius\Component\Resource\Repository\RepositoryInterface;

/**
 * @extends ServiceEntityRepository<Book>
 *
 * @method Book|null find($id, $lockMode = null, $lockVersion = null)
 * @method Book|null findOneBy(array $criteria, array $orderBy = null)
 * @method Book[]    findAll()
 * @method Book[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BookRepository extends ServiceEntityRepository implements RepositoryInterface
{
    use ResourceRepositoryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    /**
     * The books of the "other books" live grid of the book page, without the book itself.
     */
    public function createForBookGrid(int $bookId): QueryBuilder
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.id != :bookId')
            ->setParameter('bookId', $bookId)
        ;
    }

    /**
     * @return array<string, int> the number of books, indexed by category
     */
    public function countByCategory(): array
    {
        /** @var list<array{category: BookCategory|null, books_count: int|string}> $rows */
        $rows = $this->createQueryBuilder('o')
            ->select('o.category AS category', 'COUNT(o.id) AS books_count')
            ->andWhere('o.category IS NOT NULL')
            ->groupBy('o.category')
            ->orderBy('books_count', 'DESC')
            ->getQuery()
            ->getResult()
        ;

        $counts = [];
        foreach ($rows as $row) {
            if (null === $row['category']) {
                continue;
            }

            $counts[$row['category']->value] = (int) $row['books_count'];
        }

        return $counts;
    }
}
