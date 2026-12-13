<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Store;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Store>
 */
class StoreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Store::class);
    }

    /** @return list<array{id: int, label: string}> */
    public function searchForDiary(string $query): array
    {
        $builder = $this->createQueryBuilder('store')
            ->select('store.id AS id', 'store.name AS name', 'store.city AS city')
            ->where('store.inactivated_at IS NULL')
            ->orderBy('store.name', 'ASC')
            ->setMaxResults(10);

        if ('' !== trim($query)) {
            $builder->andWhere('LOWER(store.name) LIKE :query OR LOWER(store.city) LIKE :query')
                ->setParameter('query', '%'.mb_strtolower(trim($query)).'%');
        }

        return array_map(static fn (array $store): array => [
            'id' => (int) $store['id'],
            'label' => $store['name'].' · '.$store['city'],
        ], array_values($builder->getQuery()->getArrayResult()));
    }

//    /**
//     * @return Store[] Returns an array of Store objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('s.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Store
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
