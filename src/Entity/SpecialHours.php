<?php

namespace App\Entity;

use App\Repository\SpecialHoursRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SpecialHoursRepository::class)]
#[ORM\Index(columns: ['date'], name: 'idx_special_hours_date')]
class SpecialHours
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, unique: true)]
    private \DateTimeInterface $date;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $openFrom = null;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $openTo = null;

    #[ORM\Column]
    private bool $closed = false;

    /** e.g. "Štátny sviatok", "Sanitárny deň" */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $reason = null;

    public function __construct()
    {
        $this->date = new \DateTime();
    }

    public function getId(): ?int { return $this->id; }

    public function getDate(): \DateTimeInterface { return $this->date; }
    public function setDate(\DateTimeInterface $date): static { $this->date = $date; return $this; }

    public function getOpenFrom(): ?\DateTimeInterface { return $this->openFrom; }
    public function setOpenFrom(?\DateTimeInterface $openFrom): static { $this->openFrom = $openFrom; return $this; }

    public function getOpenTo(): ?\DateTimeInterface { return $this->openTo; }
    public function setOpenTo(?\DateTimeInterface $openTo): static { $this->openTo = $openTo; return $this; }

    public function isClosed(): bool { return $this->closed; }
    public function setClosed(bool $closed): static { $this->closed = $closed; return $this; }

    public function getReason(): ?string { return $this->reason; }
    public function setReason(?string $reason): static { $this->reason = $reason; return $this; }
}