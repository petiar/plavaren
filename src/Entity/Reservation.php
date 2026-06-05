<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private \DateTimeInterface $date;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private \DateTimeInterface $timeFrom;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private \DateTimeInterface $timeTo;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $laneCount = 1;

    #[ORM\ManyToOne(targetEntity: Institution::class, inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Institution $institution = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $note = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->date = new \DateTime();
        $this->timeFrom = new \DateTime('00:00');
        $this->timeTo = new \DateTime('00:00');
    }

    public function getId(): ?int { return $this->id; }

    public function getDate(): \DateTimeInterface { return $this->date; }
    public function setDate(\DateTimeInterface $date): static { $this->date = $date; return $this; }

    public function getTimeFrom(): \DateTimeInterface { return $this->timeFrom; }
    public function setTimeFrom(\DateTimeInterface $timeFrom): static { $this->timeFrom = $timeFrom; return $this; }

    public function getTimeTo(): \DateTimeInterface { return $this->timeTo; }
    public function setTimeTo(\DateTimeInterface $timeTo): static { $this->timeTo = $timeTo; return $this; }

    public function getLaneCount(): int { return $this->laneCount; }
    public function setLaneCount(int $laneCount): static { $this->laneCount = $laneCount; return $this; }

    public function getInstitution(): ?Institution { return $this->institution; }
    public function setInstitution(?Institution $institution): static { $this->institution = $institution; return $this; }

    public function getNote(): ?string { return $this->note; }
    public function setNote(?string $note): static { $this->note = $note; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}