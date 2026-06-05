<?php

namespace App\Controller;

use App\Repository\SpecialHoursRepository;
use App\Repository\StandardHoursRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ContactController extends AbstractController
{
    #[Route('/kontakt', name: 'contact')]
    public function index(
        StandardHoursRepository $standardRepo,
        SpecialHoursRepository $specialRepo,
    ): Response {
        $standardHours  = $standardRepo->findAllIndexed();
        $upcomingSpecial = $specialRepo->findUpcoming();

        return $this->render('contact/index.html.twig', [
            'standardHours'   => $standardHours,
            'upcomingSpecial' => $upcomingSpecial,
        ]);
    }
}