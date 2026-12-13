<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Report;
use App\Entity\BubbleTea;
use App\Entity\Store;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Report>
 */
class ReportRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Report::class);
    }

    public function existsForAuthorAndBubbleTea(User $author, BubbleTea $bubbleTea): bool
    {
        return $this->count([
            'author' => $author,
            'bubbleTea' => $bubbleTea,
        ]) > 0;
    }

    public function existsForAuthorAndStore(User $author, Store $store): bool
    {
        return $this->count([
            'author' => $author,
            'store' => $store,
        ]) > 0;
    }

}
