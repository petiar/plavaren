<?php

namespace App\Controller\Admin;

use App\Entity\Institution;
use App\Form\InstitutionType;
use App\Repository\InstitutionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[Route('/admin/institutions', name: 'admin_institution_')]
class InstitutionController extends AbstractController
{
    #[Route('/quick-create', name: 'quick_create', methods: ['POST'])]
    public function quickCreate(
        Request $request,
        EntityManagerInterface $em,
        CsrfTokenManagerInterface $csrfTokenManager,
    ): JsonResponse {
        $token = new CsrfToken('institution_quick_create', $request->request->get('_token'));
        if (!$csrfTokenManager->isTokenValid($token)) {
            return new JsonResponse(['error' => 'Invalid CSRF token'], 400);
        }

        $name = trim($request->request->get('name', ''));
        if ($name === '') {
            return new JsonResponse(['error' => 'Názov je povinný'], 422);
        }

        $institution = new Institution();
        $institution->setName($name);
        $institution->setColor($request->request->get('color', '#1a4f72'));
        $institution->setDescription($request->request->get('description') ?: null);

        $em->persist($institution);
        $em->flush();

        return new JsonResponse([
            'id'    => $institution->getId(),
            'name'  => $institution->getName(),
            'color' => $institution->getColor(),
        ]);
    }

    #[Route('', name: 'index')]
    public function index(InstitutionRepository $repo): Response
    {
        return $this->render('admin/institution/index.html.twig', [
            'institutions' => $repo->findAll(),
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $institution = new Institution();
        $form = $this->createForm(InstitutionType::class, $institution);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($institution);
            $em->flush();
            $this->addFlash('success', 'Inštitúcia bola uložená.');
            return $this->redirectToRoute('admin_institution_index');
        }

        return $this->render('admin/institution/form.html.twig', [
            'form'  => $form,
            'title' => 'Nová inštitúcia',
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(Institution $institution, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(InstitutionType::class, $institution);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Inštitúcia bola upravená.');
            return $this->redirectToRoute('admin_institution_index');
        }

        return $this->render('admin/institution/form.html.twig', [
            'form'  => $form,
            'title' => 'Upraviť inštitúciu',
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Institution $institution, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete-institution-' . $institution->getId(), $request->request->get('_token'))) {
            $em->remove($institution);
            $em->flush();
            $this->addFlash('success', 'Inštitúcia bola vymazaná.');
        }

        return $this->redirectToRoute('admin_institution_index');
    }
}