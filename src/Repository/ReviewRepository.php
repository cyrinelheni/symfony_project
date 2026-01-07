<?php

namespace App\Repository;

use App\Entity\Review;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Review>
 */
class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    public function findApprovedReviewsForProduct(Product $product): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.customer', 'c')
            ->addSelect('c')
            ->where('r.product = :product')
            ->andWhere('r.isApproved = :approved')
            ->orderBy('r.createdAt', 'DESC')
            ->setParameter('product', $product)
            ->setParameter('approved', true)
            ->getQuery()
            ->getResult();
    }

    public function findPendingReviews(): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.product', 'p')
            ->leftJoin('r.customer', 'c')
            ->addSelect('p', 'c')
            ->where('r.isApproved = :approved')
            ->orderBy('r.createdAt', 'DESC')
            ->setParameter('approved', false)
            ->getQuery()
            ->getResult();
    }

    public function getAverageRatingForProduct(Product $product): float
    {
        $result = $this->createQueryBuilder('r')
            ->select('AVG(r.rating) as avgRating')
            ->where('r.product = :product')
            ->andWhere('r.isApproved = :approved')
            ->setParameter('product', $product)
            ->setParameter('approved', true)
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? (float) $result : 0.0;
    }

    public function getReviewCountForProduct(Product $product): int
    {
        return $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.product = :product')
            ->andWhere('r.isApproved = :approved')
            ->setParameter('product', $product)
            ->setParameter('approved', true)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
