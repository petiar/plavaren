<?php

namespace App\Controller;

use App\Repository\PriceItemRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PriceController extends AbstractController
{
    #[Route('/cennik', name: 'price')]
    public function index(PriceItemRepository $repo): Response
    {
        return $this->render('price/index.html.twig', [
            'items' => $repo->findBy([], ['sortOrder' => 'ASC', 'id' => 'ASC']),
        ]);
    }
}