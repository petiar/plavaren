<?php

namespace App\Repository;

use App\Entity\Reservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /** @return Reservation[] */
    public function findByDate(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.date = :date')
            ->setParameter('date', $date->format('Y-m-d'))
            ->addOrderBy('r.timeFrom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Returns total reserved lanes at a specific date+time point.
     */
    public function countReservedLanesAt(\DateTimeInterface $date, \DateTimeInterface $time): int
    {
        $result = $this->createQueryBuilder('r')
            ->select('SUM(r.laneCount)')
            ->andWhere('r.date = :date')
            ->andWhere('r.timeFrom <= :time')
            ->andWhere('r.timeTo > :time')
            ->setParameter('date', $date->format('Y-m-d'))
            ->setParameter('time', $time->format('H:i:s'))
            ->getQuery()
            ->getSingleScalarResult();

        return (int) ($result ?? 0);
    }
}