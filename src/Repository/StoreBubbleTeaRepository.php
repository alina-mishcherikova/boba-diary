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
}
