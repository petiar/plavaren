<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;

class HomeTileService
{
    public const TOTAL_LANES = 6;

    public function __construct(
        private OpeningHoursResolver $hoursResolver,
        private ReservationRepository $reservationRepository,
    ) {}

    /**
     * Returns up to 3 time-segment tiles starting from the most relevant moment:
     * - if pool is open now: start from the current segment
     * - if pool is closed: start from the next opening time
     *
     * Each tile: [from, to, free, reserved, total, isNow, dayLabel]
     *
     * @return list<array{from: \DateTime, to: \DateTime, free: int, reserved: int, total: int, isNow: bool, dayLabel: string|null}>
     */
    public function buildTiles(\DateTimeInterface $now): array
    {
        $tiles      = [];
        $searchFrom = clone $now;
        $todayStr   = (new \DateTime())->setTimestamp($now->getTimestamp())->format('Y-m-d');
        $today      = new \DateTime('today');
        $tomorrow   = new \DateTime('tomorrow');
        $iterations = 0;

        while (count($tiles) < 3 && $iterations < 14) {
            $iterations++;

            $period = $this->findNextOpenPeriod($searchFrom);
            if ($period === null) {
                break;
            }

            ['date' => $date, 'openFrom' => $openFrom, 'openTo' => $openTo] = $period;

            $reservations = $this->reservationRepository->findByDate($date);
            $breakpoints  = $this->buildBreakpoints($openFrom, $openTo, $reservations, $date->format('Y-m-d'));

            $isToday  = $date->format('Y-m-d') === $todayStr;
            $startIdx = 0;

            if ($isToday) {
                foreach ($breakpoints as $i => $bp) {
                    if ($bp <= $now) {
                        $startIdx = $i;
                    }
                }
            }

            $fmt = new \IntlDateFormatter('sk_SK', \IntlDateFormatter::LONG, \IntlDateFormatter::NONE, null, null, 'd. MMMM');
            $dayLabel = match (true) {
                $date->format('Y-m-d') === $today->format('Y-m-d')    => null,
                $date->format('Y-m-d') === $tomorrow->format('Y-m-d') => 'Zajtra',
                default => $fmt->format($date),
            };

            for ($i = $startIdx; $i < count($breakpoints) - 1 && count($tiles) < 3; $i++) {
                $segFrom  = $breakpoints[$i];
                $segTo    = $breakpoints[$i + 1];
                $reserved = min(
                    $this->reservationRepository->countReservedLanesAt($segFrom, $segFrom),
                    self::TOTAL_LANES,
                );

                $tiles[] = [
                    'from'     => $segFrom,
                    'to'       => $segTo,
                    'free'     => self::TOTAL_LANES - $reserved,
                    'reserved' => $reserved,
                    'total'    => self::TOTAL_LANES,
                    'isNow'    => $isToday && $segFrom <= $now && $segTo > $now,
                    'dayLabel' => $dayLabel,
                ];
            }

            // If we still need more tiles, jump past this period's closing time
            $searchFrom = (clone $openTo)->modify('+1 minute');
        }

        return $tiles;
    }

    /**
     * Finds the next period when the pool is open, starting from $from.
     * If pool is currently open, returns today's period (with the actual openFrom/openTo).
     * If pool closed for today, checks subsequent days (up to 14).
     *
     * @return array{date: \DateTime, openFrom: \DateTime, openTo: \DateTime}|null
     */
    private function findNextOpenPeriod(\DateTimeInterface $from): ?array
    {
        $date = new \DateTime((new \DateTime())->setTimestamp($from->getTimestamp())->format('Y-m-d'));

        for ($i = 0; $i < 14; $i++) {
            $hours = $this->hoursResolver->resolve($date);

            if (!$hours['closed'] && $hours['openFrom'] && $hours['openTo']) {
                $openFrom = (new \DateTime($date->format('Y-m-d')))
                    ->setTime((int) $hours['openFrom']->format('H'), (int) $hours['openFrom']->format('i'));
                $openTo = (new \DateTime($date->format('Y-m-d')))
                    ->setTime((int) $hours['openTo']->format('H'), (int) $hours['openTo']->format('i'));

                // Pool hasn't closed yet on this day
                if ($openTo > $from) {
                    return [
                        'date'     => clone $date,
                        'openFrom' => $openFrom,
                        'openTo'   => $openTo,
                    ];
                }
            }

            $date->modify('+1 day');
        }

        return null;
    }

    /**
     * Builds sorted, deduplicated list of breakpoints within [openFrom, openTo]:
     * - openFrom itself
     * - each full clock-hour strictly between openFrom and openTo
     * - each reservation boundary strictly between openFrom and openTo
     * - openTo itself
     *
     * @param Reservation[] $reservations
     * @return \DateTime[]
     */
    private function buildBreakpoints(
        \DateTime $openFrom,
        \DateTime $openTo,
        array $reservations,
        string $dateStr,
    ): array {
        $points = [clone $openFrom, clone $openTo];

        // Full hours
        $startHour = (int) $openFrom->format('H') + ((int) $openFrom->format('i') > 0 ? 1 : 0);
        $endHour   = (int) $openTo->format('H');
        for ($h = $startHour; $h <= $endHour; $h++) {
            $pt = new \DateTime(sprintf('%s %02d:00', $dateStr, $h));
            if ($pt > $openFrom && $pt < $openTo) {
                $points[] = $pt;
            }
        }

        // Reservation boundaries
        foreach ($reservations as $reservation) {
            foreach ([$reservation->getTimeFrom(), $reservation->getTimeTo()] as $t) {
                $pt = new \DateTime($dateStr . ' ' . $t->format('H:i:s'));
                if ($pt > $openFrom && $pt < $openTo) {
                    $points[] = $pt;
                }
            }
        }

        // Sort
        usort($points, fn(\DateTime $a, \DateTime $b) => $a <=> $b);

        // Deduplicate by H:i
        $seen   = [];
        $unique = [];
        foreach ($points as $pt) {
            $key = $pt->format('H:i');
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $unique[]   = $pt;
            }
        }

        return $unique;
    }
}