<?php

namespace App\Controller\Admin;

use App\Entity\GalleryImage;
use App\Repository\GalleryImageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/gallery', name: 'admin_gallery_')]
class GalleryController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(GalleryImageRepository $repo): Response
    {
        return $this->render('admin/gallery/index.html.twig', [
            'images' => $repo->findBy([], ['sortOrder' => 'ASC', 'createdAt' => 'DESC']),
        ]);
    }

    #[Route('/upload', name: 'upload', methods: ['POST'])]
    public function upload(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $files = $request->files->get('images', []);

        foreach ($files as $imageFile) {
            $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();

            try {
                $imageFile->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/gallery',
                    $newFilename
                );

                $image = new GalleryImage();
                $image->setFilename('uploads/gallery/' . $newFilename);
                $image->setCaption($request->request->get('caption', ''));
                $em->persist($image);
            } catch (FileException) {
                // Skip failed uploads
            }
        }

        $em->flush();
        $this->addFlash('success', 'Fotografie boli nahrané.');

        return $this->redirectToRoute('admin_gallery_index');
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(GalleryImage $image, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete-gallery-' . $image->getId(), $request->request->get('_token'))) {
            $filePath = $this->getParameter('kernel.project_dir') . '/public/' . $image->getFilename();
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $em->remove($image);
            $em->flush();
            $this->addFlash('success', 'Fotografia bola vymazaná.');
        }

        return $this->redirectToRoute('admin_gallery_index');
    }
}