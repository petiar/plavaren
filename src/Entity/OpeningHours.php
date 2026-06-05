<?php

namespace App\Entity;

use App\Repository\OpeningHoursRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OpeningHoursRepository::class)]
class OpeningHours
{
    // Day of week: 1 = Monday, 7 = Sunday (ISO-8601)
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

    #[ORM\Column(type: Types::SMALLINT)]
    private int $dayFrom = 1;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $dayTo = 5;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private \DateTimeInterface $openFrom;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private \DateTimeInterface $openTo;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $label = null;

    public function __construct()
    {
        $this->openFrom = new \DateTime('06:00');
        $this->openTo = new \DateTime('22:00');
    }

    public function getId(): ?int { return $this->id; }

    public function getDayFrom(): int { return $this->dayFrom; }
    public function setDayFrom(int $dayFrom): static { $this->dayFrom = $dayFrom; return $this; }

    public function getDayTo(): int { return $this->dayTo; }
    public function setDayTo(int $dayTo): static { $this->dayTo = $dayTo; return $this; }

    public function getOpenFrom(): \DateTimeInterface { return $this->openFrom; }
    public function setOpenFrom(\DateTimeInterface $openFrom): static { $this->openFrom = $openFrom; return $this; }

    public function getOpenTo(): \DateTimeInterface { return $this->openTo; }
    public function setOpenTo(\DateTimeInterface $openTo): static { $this->openTo = $openTo; return $this; }

    public function getLabel(): ?string { return $this->label; }
    public function setLabel(?string $label): static { $this->label = $label; return $this; }

    public function getDayRangeLabel(): string
    {
        if ($this->dayFrom === $this->dayTo) {
            return self::DAYS[$this->dayFrom];
        }
        return self::DAYS[$this->dayFrom] . ' – ' . self::DAYS[$this->dayTo];
    }
}