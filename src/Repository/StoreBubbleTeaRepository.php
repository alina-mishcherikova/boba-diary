<?php

namespace App\Repository;

use App\Entity\StoreBubbleTea;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StoreBubbleTea>
 */
class StoreBubbleTeaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StoreBubbleTea::class);
    }

    /** @return list<StoreBubbleTea> */
    public function findAvailableForDiary(?int $drinkId): array
    {
        $query = $this->createQueryBuilder('item')
            ->addSelect('store', 'tea')
            ->join('item.store_id', 'store')
            ->join('item.bubbleTea', 'tea')
            ->where('item.is_available = true')
            ->andWhere('store.inactivated_at IS NULL')
            ->andWhere('tea.inactivated_at IS NULL')
            ->orderBy('tea.name', 'ASC');

        if (null !== $drinkId) {
            $query->andWhere('tea.id = :drink')->setParameter('drink', $drinkId);
        }

        return $query->getQuery()->getResult();
    }

    /** @return list<array{id: int, label: string}> */
    public function searchAvailableForDiary(string $query, int $storeId): array
    {
        $rows = $this->createQueryBuilder('item')
            ->select('item.id AS id', 'tea.name AS label')
            ->join('item.store_id', 'store')
            ->join('item.bubbleTea', 'tea')
            ->where('item.is_available = true')
            ->andWhere('store.id = :storeId')
            ->andWhere('store.inactivated_at IS NULL')
            ->andWhere('tea.inactivated_at IS NULL')
            ->andWhere('LOWER(tea.name) LIKE :query')
            ->setParameter('storeId', $storeId)
            ->setParameter('query', '%'.mb_strtolower(trim($query)).'%')
            ->orderBy('tea.name', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'label' => (string) $row['label'],
        ], array_values($rows));
    }
}
