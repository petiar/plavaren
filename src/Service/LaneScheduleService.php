<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;

class LaneScheduleService
{
    public const TOTAL_LANES = 6;

    /** Pixels per minute — controls vertical scale of the Gantt chart */
    public const PX_PER_MINUTE = 1.5;

    public function __construct(private ReservationRepository $reservationRepository) {}

    public function getFreeLanesAt(\DateTimeInterface $dateTime): int
    {
        $reserved = $this->reservationRepository->countReservedLanesAt($dateTime, $dateTime);
        return max(0, self::TOTAL_LANES - min($reserved, self::TOTAL_LANES));
    }

    /**
     * Builds a timeline of intervals for a given day (used on public schedule page).
     *
     * @return array<int, array{from: \DateTime, to: \DateTime, reserved: int, free: int}>
     */
    public function buildDayTimeline(\DateTimeInterface $date): array
    {
        $reservations = $this->reservationRepository->findByDate($date);

        if (empty($reservations)) {
            return [];
        }

        $timePoints = [];
        foreach ($reservations as $reservation) {
            $timePoints[] = $reservation->getTimeFrom()->format('H:i');
            $timePoints[] = $reservation->getTimeTo()->format('H:i');
        }
        $timePoints = array_unique($timePoints);
        sort($timePoints);

        $dateStr = (new \DateTime())->setTimestamp($date->getTimestamp())->format('Y-m-d');
        $timeline = [];
        $count = count($timePoints);

        for ($i = 0; $i < $count - 1; $i++) {
            $reserved = 0;
            foreach ($reservations as $reservation) {
                $resFrom = $reservation->getTimeFrom()->format('H:i');
                $resTo   = $reservation->getTimeTo()->format('H:i');
                if ($resFrom <= $timePoints[$i] && $resTo >= $timePoints[$i + 1]) {
                    $reserved += $reservation->getLaneCount();
                }
            }
            $reserved = min($reserved, self::TOTAL_LANES);
            $timeline[] = [
                'from'     => new \DateTime($dateStr . ' ' . $timePoints[$i]),
                'to'       => new \DateTime($dateStr . ' ' . $timePoints[$i + 1]),
                'reserved' => $reserved,
                'free'     => self::TOTAL_LANES - $reserved,
            ];
        }

        return $timeline;
    }

    /**
     * Assigns reservations to specific lane slots using a greedy first-fit algorithm.
     * Returns Gantt-ready items with pixel positions for a given day and time range.
     *
     * @param Reservation[]           $reservations
     * @param \DateTimeInterface      $dayStart     Opening time
     * @param \DateTimeInterface      $dayEnd       Closing time
     * @return array{
     *     items: list<array{reservation: Reservation, laneStart: int, laneCount: int, top: float, height: float}>,
     *     totalHeight: float,
     *     hourMarkers: list<array{label: string, top: float}>,
     *     startHour: int,
     *     endHour: int,
     * }
     */
    public function buildGantt(
        array $reservations,
        \DateTimeInterface $dayStart,
        \DateTimeInterface $dayEnd,
    ): array {
        $startMin = $this->toMinutes($dayStart);
        $endMin   = $this->toMinutes($dayEnd);
        $totalMin = $endMin - $startMin;

        // Assign each reservation to lane slots (greedy first-fit)
        usort($reservations, fn(Reservation $a, Reservation $b)
            => $a->getTimeFrom()->format('H:i') <=> $b->getTimeFrom()->format('H:i'));

        // lane => minute when it becomes free again
        $laneFreeAt = array_fill(1, self::TOTAL_LANES, 0);
        $items = [];

        foreach ($reservations as $reservation) {
            $resFromMin = $this->toMinutes($reservation->getTimeFrom());
            $resToMin   = $this->toMinutes($reservation->getTimeTo());
            $needed     = $reservation->getLaneCount();

            // Find first $needed free lanes
            $assigned = [];
            for ($lane = 1; $lane <= self::TOTAL_LANES && count($assigned) < $needed; $lane++) {
                if ($laneFreeAt[$lane] <= $resFromMin) {
                    $assigned[] = $lane;
                }
            }

            // Fallback: overflow — place on first lanes anyway (data integrity issue)
            if (count($assigned) < $needed) {
                for ($lane = 1; $lane <= self::TOTAL_LANES && count($assigned) < $needed; $lane++) {
                    if (!in_array($lane, $assigned, true)) {
                        $assigned[] = $lane;
                    }
                }
            }

            $laneStart = min($assigned);
            foreach ($assigned as $lane) {
                $laneFreeAt[$lane] = $resToMin;
            }

            $top    = max(0.0, ($resFromMin - $startMin) * self::PX_PER_MINUTE);
            $height = max(20.0, ($resToMin - $resFromMin) * self::PX_PER_MINUTE);

            $items[] = [
                'reservation' => $reservation,
                'laneStart'   => $laneStart,
                'laneCount'   => $needed,
                'top'         => $top,
                'height'      => $height,
            ];
        }

        // Hour markers
        $startHour = (int) $dayStart->format('H');
        $endHour   = (int) $dayEnd->format('H');
        $hourMarkers = [];
        for ($h = $startHour; $h <= $endHour; $h++) {
            $hourMarkers[] = [
                'label' => sprintf('%02d:00', $h),
                'top'   => ($h * 60 - $startMin) * self::PX_PER_MINUTE,
            ];
        }

        return [
            'items'       => $items,
            'totalHeight' => $totalMin * self::PX_PER_MINUTE,
            'hourMarkers' => $hourMarkers,
            'startHour'   => $startHour,
            'endHour'     => $endHour,
        ];
    }

    private function toMinutes(\DateTimeInterface $time): int
    {
        return (int) $time->format('H') * 60 + (int) $time->format('i');
    }
}