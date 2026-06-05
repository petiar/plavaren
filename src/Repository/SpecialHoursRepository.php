<?php

namespace App\Repository;

use App\Entity\SpecialHours;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SpecialHoursRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SpecialHours::class);
    }

    public function findForDate(\DateTimeInterface $date): ?SpecialHours
    {
        return $this->findOneBy(['date' => $date]);
    }

    /** @return SpecialHours[] */
    public function findUpcoming(): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.date >= :today')
            ->setParameter('today', new \DateTime('today'))
            ->orderBy('s.date', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return SpecialHours[] */
    public function findAll(): array
    {
        return $this->findBy([], ['date' => 'DESC']);
    }
}