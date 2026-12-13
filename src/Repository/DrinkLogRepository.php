<?php

namespace App\Repository;

use App\Entity\DrinkLog;
use App\Entity\StoreBubbleTea;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DrinkLog>
 */
class DrinkLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DrinkLog::class);
    }

    /** @return array{drinksTried: int, storesVisited: int} */
    public function getProfileStats(int $userId): array
    {
        $stats = $this->forUser($userId)
            ->select('COUNT(log.id) AS drinksTried', 'COUNT(DISTINCT IDENTITY(menu.store_id)) AS storesVisited')
            ->getQuery()
            ->getSingleResult();

        return [
            'drinksTried' => (int) $stats['drinksTried'],
            'storesVisited' => (int) $stats['storesVisited'],
        ];
    }

    /** @return list<array{0: DrinkLog, drinkName: ?string, drinkImage: ?string, storeName: ?string, storeCity: ?string}> */
    public function findEntriesForUser(int $userId, ?int $limit = null, ?int $drinkId = null): array
    {
        $query = $this->forUser($userId)
            ->addSelect('tea.name AS drinkName', 'tea.image_name AS drinkImage', 'store.name AS storeName', 'store.city AS storeCity')
            ->leftJoin('menu.bubbleTea', 'tea')
            ->leftJoin('menu.store_id', 'store')
            ->orderBy('log.consumed_at', 'DESC')
            ->addOrderBy('log.id', 'DESC')
            ->setMaxResults($limit);

        if (null !== $drinkId) {
            $query->andWhere('tea.id = :drinkId')->setParameter('drinkId', $drinkId);
        }

        return $query->getQuery()->getResult();
    }

    /** @return array<int, float> */
    public function getAverageRatings(int $storeId): array
    {
        $ratings = $this->createQueryBuilder('log')
            ->innerJoin(StoreBubbleTea::class, 'menu', 'ON', 'menu.id = log.store_bubble_tea_id')
            ->select('IDENTITY(menu.bubbleTea) AS drinkId', 'AVG(log.rating) AS rating')
            ->andWhere('menu.store_id = :storeId')
            ->setParameter('storeId', $storeId)
            ->groupBy('menu.bubbleTea')
            ->getQuery()
            ->getArrayResult();

        return array_map(floatval(...), array_column($ratings, 'rating', 'drinkId'));
    }

    /**
     * @return list<array{
     *     storeId: int,
     *     rating: float,
     *     total: int,
     *     personal: int
     * }>
     */
    public function getDrinkRatingCounts(int $drinkId, int $userId): array
    {
        $ratings = $this->createQueryBuilder('log')
            ->innerJoin(StoreBubbleTea::class, 'menu', 'ON', 'menu.id = log.store_bubble_tea_id')
            ->select(
                'IDENTITY(menu.store_id) AS storeId',
                'log.rating AS rating',
                'COUNT(log.id) AS total',
                'SUM(CASE WHEN log.user_id = :userId THEN 1 ELSE 0 END) AS personal',
            )
            ->where('menu.bubbleTea = :drinkId')
            ->setParameter('drinkId', $drinkId)
            ->setParameter('userId', $userId)
            ->groupBy('menu.store_id', 'log.rating')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'storeId' => (int) $row['storeId'],
            'rating' => (float) $row['rating'],
            'total' => (int) $row['total'],
            'personal' => (int) $row['personal'],
        ], array_values($ratings));
    }

    private function forUser(int $userId): QueryBuilder
    {
        return $this->createQueryBuilder('log')
            ->leftJoin(StoreBubbleTea::class, 'menu', 'ON', 'menu.id = log.store_bubble_tea_id')
            ->andWhere('log.user_id = :userId')
            ->setParameter('userId', $userId);
    }
}
