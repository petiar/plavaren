<?php

namespace App\Controller;

use App\Repository\NewsPostRepository;
use App\Service\HomeTileService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'home')]
    public function index(
        HomeTileService $homeTileService,
        NewsPostRepository $newsPostRepository,
    ): Response {
        $tiles      = $homeTileService->buildTiles(new \DateTime());
        $latestNews = $newsPostRepository->findPublished(3);

        return $this->render('home/index.html.twig', [
            'tiles'      => $tiles,
            'latestNews' => $latestNews,
        ]);
    }
}