<?php

namespace App\Repository;

use App\Entity\StockAlert;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StockAlert>
 */
class StockAlertRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StockAlert::class);
    }

    public function findActiveAlerts(): array
    {
        return $this->createQueryBuilder('sa')
            ->leftJoin('sa.product', 'p')
            ->addSelect('p')
            ->where('sa.isActive = :isActive')
            ->andWhere('p.stock <= sa.threshold')
            ->setParameter('isActive', true)
            ->getQuery()
            ->getResult();
    }

    public function findAlertsForProduct(Product $product): array
    {
        return $this->createQueryBuilder('sa')
            ->where('sa.product = :product')
            ->andWhere('sa.isActive = :isActive')
            ->setParameter('product', $product)
            ->setParameter('isActive', true)
            ->getQuery()
            ->getResult();
    }
}
