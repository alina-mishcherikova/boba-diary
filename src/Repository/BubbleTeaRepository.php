<?php

namespace App\Repository;

use App\Entity\BubbleTea;
use App\Entity\User;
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
    public function searchForExplore(string $query, User $user): array
    {
        $rows = $this->createQueryBuilder('drink')
            ->select('drink.id AS id', 'drink.name AS label')
            ->where('drink.inactivated_at IS NULL')
            ->andWhere('NOT EXISTS (SELECT report.id FROM App\\Entity\\Report report WHERE report.bubbleTea = drink AND report.author = :user)')
            ->andWhere('LOWER(drink.name) LIKE :query')
            ->setParameter('user', $user)
            ->setParameter('query', '%'.mb_strtolower(trim($query)).'%')
            ->orderBy('drink.name', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'label' => (string) $row['label'],
        ], array_values($rows));
    }

    /** @return list<BubbleTea> */
    public function findForExplore(User $user): array
    {
        return $this->createQueryBuilder('drink')
            ->where('drink.inactivated_at IS NULL')
            ->andWhere('NOT EXISTS (SELECT report.id FROM App\\Entity\\Report report WHERE report.bubbleTea = drink AND report.author = :user)')
            ->setParameter('user', $user)
            ->orderBy('drink.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countForExplore(User $user): int
    {
        return (int) $this->createQueryBuilder('drink')
            ->select('COUNT(drink.id)')
            ->where('drink.inactivated_at IS NULL')
            ->andWhere('NOT EXISTS (SELECT report.id FROM App\\Entity\\Report report WHERE report.bubbleTea = drink AND report.author = :user)')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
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
