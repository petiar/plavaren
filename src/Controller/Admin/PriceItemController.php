<?php

namespace App\Controller\Admin;

use App\Entity\PriceItem;
use App\Form\PriceItemType;
use App\Repository\PriceItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/price', name: 'admin_price_')]
class PriceItemController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(PriceItemRepository $repo): Response
    {
        return $this->render('admin/price/index.html.twig', [
            'items' => $repo->findBy([], ['sortOrder' => 'ASC', 'id' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $item = new PriceItem();
        $form = $this->createForm(PriceItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($item);
            $em->flush();
            $this->addFlash('success', 'Položka cenníka bola uložená.');
            return $this->redirectToRoute('admin_price_index');
        }

        return $this->render('admin/price/form.html.twig', [
            'form'  => $form,
            'title' => 'Nová položka',
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(PriceItem $item, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(PriceItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Položka cenníka bola upravená.');
            return $this->redirectToRoute('admin_price_index');
        }

        return $this->render('admin/price/form.html.twig', [
            'form'  => $form,
            'title' => 'Upraviť položku',
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(PriceItem $item, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete-price-' . $item->getId(), $request->request->get('_token'))) {
            $em->remove($item);
            $em->flush();
            $this->addFlash('success', 'Položka cenníka bola vymazaná.');
        }

        return $this->redirectToRoute('admin_price_index');
    }
}