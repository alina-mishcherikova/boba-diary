<?php

namespace App\Service;

use App\Entity\BubbleTea;
use App\Entity\Store;
use App\Repository\DrinkLogRepository;

final class DrinkDetails
{
    public function __construct(private readonly DrinkLogRepository $logs)
    {
    }

    /**
     * @return array{
     *     rating: ?float,
     *     tastings: int,
     *     personal: int,
     *     spread: array<int, int>,
     *     stores: list<array{store: Store, currency: ?string, price: ?string, rating: ?float}>,
     *     storeCount: int,
     *     fromPrice: ?string,
     *     fromCurrency: int|string|null
     * }
     */
    public function forDrink(BubbleTea $drink, int $userId): array
    {
        $spread = array_fill_keys([5, 4, 3, 2, 1], 0);
        $tastings = $personal = $ratingSum = 0;
        $storeCounts = $storeSums = [];

        foreach ($this->logs->getDrinkRatingCounts($drink->getId(), $userId) as $row) {
            $rating = $row['rating'];
            $count = $row['total'];
            $storeId = $row['storeId'];

            $tastings += $count;
            $personal += $row['personal'];
            $ratingSum += $rating * $count;
            $spread[max(1, min(5, (int) round($rating)))] += $count;
            $storeCounts[$storeId] = ($storeCounts[$storeId] ?? 0) + $count;
            $storeSums[$storeId] = ($storeSums[$storeId] ?? 0) + $rating * $count;
        }

        $stores = $prices = [];
        foreach ($drink->getStoreBubbleTeas() as $item) {
            $store = $item->getStoreId();
            if (!$item->isAvailable() || !$store || $store->getInactivatedAt()) {
                continue;
            }

            $storeId = $store->getId();
            $currency = $store->getCurrency()?->getCode();
            $price = $item->getPrice();
            $stores[] = [
                'store' => $store,
                'currency' => $currency,
                'price' => $price,
                'rating' => isset($storeSums[$storeId], $storeCounts[$storeId])
                    ? $storeSums[$storeId] / $storeCounts[$storeId]
                    : null,
            ];

            if (null !== $currency && null !== $price) {
                $prices[$currency] = min($prices[$currency] ?? $price, $price);
            }
        }

        usort($stores, static fn (array $a, array $b): int => ($b['rating'] ?? -1) <=> ($a['rating'] ?? -1)
            ?: strcasecmp($a['store']->getName(), $b['store']->getName()));

        return [
            'rating' => $tastings ? $ratingSum / $tastings : null,
            'tastings' => $tastings,
            'personal' => $personal,
            'spread' => $spread,
            'stores' => $stores,
            'storeCount' => count(array_unique(array_map(static fn (array $offer): int => $offer['store']->getId(), $stores))),
            'fromPrice' => 1 === count($prices) ? reset($prices) : null,
            'fromCurrency' => 1 === count($prices) ? key($prices) : null,
        ];
    }
}
