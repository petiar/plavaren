<?php

namespace App\Repository;

use App\Entity\StandardHours;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class StandardHoursRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StandardHours::class);
    }

    /**
     * Returns all 7 days indexed by dayOfWeek, creating missing rows on the fly.
     *
     * @return array<int, StandardHours>
     */
    public function findAllIndexed(): array
    {
        $rows = $this->findBy([], ['dayOfWeek' => 'ASC']);
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row->getDayOfWeek()] = $row;
        }
        return $indexed;
    }
}