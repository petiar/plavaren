<?php

namespace App\Controller;

use App\Entity\NewsPost;
use App\Repository\NewsPostRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class NewsController extends AbstractController
{
    #[Route('/novinky', name: 'news_index')]
    public function index(NewsPostRepository $newsPostRepository): Response
    {
        $posts = $newsPostRepository->findPublished(20);

        return $this->render('news/index.html.twig', [
            'posts' => $posts,
        ]);
    }

    #[Route('/novinky/{id}', name: 'news_detail', requirements: ['id' => '\d+'])]
    public function detail(NewsPost $newsPost): Response
    {
        if (!$newsPost->isPublished()) {
            throw $this->createNotFoundException();
        }

        return $this->render('news/detail.html.twig', [
            'post' => $newsPost,
        ]);
    }
}