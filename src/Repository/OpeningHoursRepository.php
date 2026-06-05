<?php

namespace App\Repository;

use App\Entity\OpeningHours;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class OpeningHoursRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OpeningHours::class);
    }

    public function findForDay(int $isoDayOfWeek): ?OpeningHours
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.dayFrom <= :day')
            ->andWhere('o.dayTo >= :day')
            ->setParameter('day', $isoDayOfWeek)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}