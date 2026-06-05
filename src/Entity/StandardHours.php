<?php

namespace App\Entity;

use App\Repository\StandardHoursRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StandardHoursRepository::class)]
class StandardHours
{
    public const DAYS = [
        1 => 'Pondelok',
        2 => 'Utorok',
        3 => 'Streda',
        4 => 'Štvrtok',
        5 => 'Piatok',
        6 => 'Sobota',
        7 => 'Nedeľa',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** ISO day of week: 1 = Monday … 7 = Sunday */
    #[ORM\Column(unique: true)]
    private int $dayOfWeek;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $openFrom = null;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $openTo = null;

    #[ORM\Column]
    private bool $closed = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $note = null;

    public function getId(): ?int { return $this->id; }

    public function getDayOfWeek(): int { return $this->dayOfWeek; }
    public function setDayOfWeek(int $dayOfWeek): static { $this->dayOfWeek = $dayOfWeek; return $this; }

    public function getDayName(): string { return self::DAYS[$this->dayOfWeek] ?? '?'; }

    public function getOpenFrom(): ?\DateTimeInterface { return $this->openFrom; }
    public function setOpenFrom(?\DateTimeInterface $openFrom): static { $this->openFrom = $openFrom; return $this; }

    public function getOpenTo(): ?\DateTimeInterface { return $this->openTo; }
    public function setOpenTo(?\DateTimeInterface $openTo): static { $this->openTo = $openTo; return $this; }

    public function isClosed(): bool { return $this->closed; }
    public function setClosed(bool $closed): static { $this->closed = $closed; return $this; }

    public function getNote(): ?string { return $this->note; }
    public function setNote(?string $note): static { $this->note = $note; return $this; }
}