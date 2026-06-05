<?php

namespace App\Service;

use App\Entity\SpecialHours;
use App\Entity\StandardHours;
use App\Repository\SpecialHoursRepository;
use App\Repository\StandardHoursRepository;

class OpeningHoursResolver
{
    public function __construct(
        private SpecialHoursRepository $specialRepo,
        private StandardHoursRepository $standardRepo,
    ) {}

    /**
     * Returns effective opening hours for a given date.
     * Special hours take precedence over standard hours.
     *
     * Returns an array:
     *   ['source'   => 'special'|'standard'|'none',
     *    'closed'   => bool,
     *    'openFrom' => \DateTimeInterface|null,
     *    'openTo'   => \DateTimeInterface|null,
     *    'note'     => string|null]
     *
     * @return array{source: string, closed: bool, openFrom: \DateTimeInterface|null, openTo: \DateTimeInterface|null, note: string|null}
     */
    public function resolve(\DateTimeInterface $date): array
    {
        // 1. Check for a special-hours override
        $special = $this->specialRepo->findForDate($date);
        if ($special instanceof SpecialHours) {
            return [
                'source'   => 'special',
                'closed'   => $special->isClosed(),
                'openFrom' => $special->getOpenFrom(),
                'openTo'   => $special->getOpenTo(),
                'note'     => $special->getReason(),
            ];
        }

        // 2. Fall back to standard hours for this day of week
        $isoDow = (int) (new \DateTime($date->format('Y-m-d')))->format('N'); // 1=Mon…7=Sun
        $indexed = $this->standardRepo->findAllIndexed();
        $standard = $indexed[$isoDow] ?? null;

        if ($standard instanceof StandardHours) {
            return [
                'source'   => 'standard',
                'closed'   => $standard->isClosed(),
                'openFrom' => $standard->getOpenFrom(),
                'openTo'   => $standard->getOpenTo(),
                'note'     => $standard->getNote(),
            ];
        }

        // 3. No hours configured at all
        return [
            'source'   => 'none',
            'closed'   => false,
            'openFrom' => null,
            'openTo'   => null,
            'note'     => null,
        ];
    }
}