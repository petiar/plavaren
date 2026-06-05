<?php

namespace App\Controller\Admin;

use App\Repository\InstitutionRepository;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard')]
    public function index(
        ReservationRepository $reservationRepository,
        InstitutionRepository $institutionRepository,
    ): Response {
        $todayReservations = $reservationRepository->findByDate(new \DateTime());

        return $this->render('admin/dashboard/index.html.twig', [
            'todayReservations' => $todayReservations,
            'institutionCount'  => $institutionRepository->count(),
        ]);
    }
}