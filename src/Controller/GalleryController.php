<?php

namespace App\Controller;

use App\Repository\GalleryImageRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GalleryController extends AbstractController
{
    #[Route('/galeria', name: 'gallery')]
    public function index(GalleryImageRepository $galleryImageRepository): Response
    {
        $images = $galleryImageRepository->findBy([], ['sortOrder' => 'ASC', 'createdAt' => 'DESC']);

        return $this->render('gallery/index.html.twig', [
            'images' => $images,
        ]);
    }
}