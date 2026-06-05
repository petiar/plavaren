<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use App\Service\LaneScheduleService;
use App\Service\OpeningHoursResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/reservations', name: 'admin_reservation_')]
class ReservationController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(ReservationRepository $reservationRepository): Response
    {
        $reservations = $reservationRepository->findBy([], ['date' => 'DESC', 'timeFrom' => 'ASC']);

        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/day/{date}', name: 'day', requirements: ['date' => '\d{4}-\d{2}-\d{2}'])]
    public function day(
        string $date,
        ReservationRepository $reservationRepository,
        LaneScheduleService $laneScheduleService,
        OpeningHoursResolver $hoursResolver,
    ): Response {
        $dateObj = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$dateObj) {
            return $this->redirectToRoute('admin_reservation_index');
        }
        $dateObj->setTime(0, 0, 0);

        $reservations = $reservationRepository->findByDate($dateObj);
        $openingHours = $hoursResolver->resolve($dateObj);

        // Determine time range for the Gantt chart
        if (!empty($openingHours['openFrom']) && !empty($openingHours['openTo'])) {
            $dayStart = \DateTime::createFromInterface($openingHours['openFrom']);
            $dayEnd   = \DateTime::createFromInterface($openingHours['openTo']);
        } else {
            // No opening hours configured — expand to cover all reservations or use default
            if (!empty($reservations)) {
                $times = array_map(fn(Reservation $r) => $r->getTimeFrom()->format('H:i'), $reservations);
                sort($times);
                $dayStart = new \DateTime($times[0]);
                $dayStart->modify('-30 minutes');

                $times = array_map(fn(Reservation $r) => $r->getTimeTo()->format('H:i'), $reservations);
                rsort($times);
                $dayEnd = new \DateTime($times[0]);
                $dayEnd->modify('+30 minutes');
            } else {
                $dayStart = new \DateTime('06:00');
                $dayEnd   = new \DateTime('22:00');
            }
        }

        $gantt = $laneScheduleService->buildGantt($reservations, $dayStart, $dayEnd);

        return $this->render('admin/reservation/day.html.twig', [
            'date'         => $dateObj,
            'openingHours' => $openingHours,
            'dayStart'     => $dayStart,
            'dayEnd'       => $dayEnd,
            'gantt'        => $gantt,
            'totalLanes'   => LaneScheduleService::TOTAL_LANES,
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $reservation = new Reservation();
        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($reservation);
            $em->flush();
            $this->addFlash('success', 'Rezervácia bola uložená.');
            return $this->redirectToRoute('admin_reservation_index');
        }

        return $this->render('admin/reservation/form.html.twig', [
            'form'  => $form,
            'title' => 'Nová rezervácia',
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Rezervácia bola upravená.');
            return $this->redirectToRoute('admin_reservation_index');
        }

        return $this->render('admin/reservation/form.html.twig', [
            'form'  => $form,
            'title' => 'Upraviť rezerváciu',
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete-reservation-' . $reservation->getId(), $request->request->get('_token'))) {
            $em->remove($reservation);
            $em->flush();
            $this->addFlash('success', 'Rezervácia bola vymazaná.');
        }

        return $this->redirectToRoute('admin_reservation_index');
    }
}