<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use App\Service\LaneScheduleService;
use App\Service\OpeningHoursResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ScheduleController extends AbstractController
{
    #[Route('/rozpis', name: 'schedule')]
    public function index(
        Request $request,
        ReservationRepository $reservationRepository,
        LaneScheduleService $laneScheduleService,
        OpeningHoursResolver $hoursResolver,
    ): Response {
        $dateParam = $request->query->get('date');

        if ($dateParam) {
            $selectedDate = \DateTime::createFromFormat('Y-m-d', $dateParam);
            if (!$selectedDate) {
                $selectedDate = new \DateTime();
            }
        } else {
            $selectedDate = new \DateTime();
        }
        $selectedDate->setTime(0, 0, 0);

        $today = new \DateTime('today');
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[] = (clone $today)->modify("+{$i} days");
        }

        $openingHours = $hoursResolver->resolve($selectedDate);

        // Determine Gantt time range from opening hours
        if (!empty($openingHours['openFrom']) && !empty($openingHours['openTo'])) {
            $dayStart = \DateTime::createFromInterface($openingHours['openFrom']);
            $dayEnd   = \DateTime::createFromInterface($openingHours['openTo']);
        } else {
            $dayStart = new \DateTime('06:00');
            $dayEnd   = new \DateTime('22:00');
        }

        $reservations = $reservationRepository->findByDate($selectedDate);
        $gantt = $laneScheduleService->buildGantt($reservations, $dayStart, $dayEnd);

        return $this->render('schedule/index.html.twig', [
            'selectedDate' => $selectedDate,
            'days'         => $days,
            'openingHours' => $openingHours,
            'dayStart'     => $dayStart,
            'dayEnd'       => $dayEnd,
            'gantt'        => $gantt,
            'totalLanes'   => LaneScheduleService::TOTAL_LANES,
        ]);
    }
}