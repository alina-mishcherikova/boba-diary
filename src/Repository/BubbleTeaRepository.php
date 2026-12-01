<?php

namespace App\Repository;

use App\Entity\BubbleTea;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BubbleTea>
 */
class BubbleTeaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BubbleTea::class);
    }

    /** @return list<array{id: int, label: string}> */
    public function searchForExplore(string $query): array
    {
        return $this->createQueryBuilder('drink')
            ->select('drink.id AS id', 'drink.name AS label')
            ->where('drink.inactivated_at IS NULL')
            ->andWhere('LOWER(drink.name) LIKE :query')
            ->setParameter('query', '%'.mb_strtolower(trim($query)).'%')
            ->orderBy('drink.name', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getArrayResult();
    }

//    /**
//     * @return BubbleTea[] Returns an array of BubbleTea objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('b.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?BubbleTea
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
