<?php

namespace App\Controller\Admin;

use App\Entity\NewsPost;
use App\Form\NewsPostType;
use App\Repository\NewsPostRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/news', name: 'admin_news_')]
class NewsPostController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(NewsPostRepository $repo): Response
    {
        return $this->render('admin/news/index.html.twig', [
            'posts' => $repo->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $post = new NewsPost();
        $form = $this->createForm(NewsPostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImageUpload($form, $post, $slugger);
            $em->persist($post);
            $em->flush();
            $this->addFlash('success', 'Novinka bola uložená.');
            return $this->redirectToRoute('admin_news_index');
        }

        return $this->render('admin/news/form.html.twig', [
            'form'  => $form,
            'post'  => $post,
            'title' => 'Nová novinka',
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(NewsPost $post, Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $form = $this->createForm(NewsPostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImageUpload($form, $post, $slugger);
            $em->flush();
            $this->addFlash('success', 'Novinka bola upravená.');
            return $this->redirectToRoute('admin_news_index');
        }

        return $this->render('admin/news/form.html.twig', [
            'form'  => $form,
            'post'  => $post,
            'title' => 'Upraviť novinku',
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(NewsPost $post, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete-news-' . $post->getId(), $request->request->get('_token'))) {
            $em->remove($post);
            $em->flush();
            $this->addFlash('success', 'Novinka bola vymazaná.');
        }

        return $this->redirectToRoute('admin_news_index');
    }

    private function handleImageUpload(\Symfony\Component\Form\FormInterface $form, NewsPost $post, SluggerInterface $slugger): void
    {
        $imageFile = $form->get('imageFile')->getData();

        if ($imageFile) {
            $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();

            try {
                $imageFile->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/news',
                    $newFilename
                );
                $post->setImage('uploads/news/' . $newFilename);
            } catch (FileException) {
                // Upload failed silently — image remains unchanged
            }
        }
    }
}