<?php

namespace App\Controller\Admin;

use App\Entity\SpecialHours;
use App\Entity\StandardHours;
use App\Form\SpecialHoursType;
use App\Repository\SpecialHoursRepository;
use App\Repository\StandardHoursRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/opening-hours', name: 'admin_hours_')]
class OpeningHoursController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(
        Request $request,
        StandardHoursRepository $standardRepo,
        SpecialHoursRepository $specialRepo,
        EntityManagerInterface $em,
    ): Response {
        // Ensure all 7 days exist in DB
        $standardHours = $this->ensureAllDays($standardRepo, $em);

        if ($request->isMethod('POST') && is_array($request->request->all('standard'))) {
            $this->handleStandardPost($request, $standardHours, $em);
            $this->addFlash('success', 'Štandardné otváracie hodiny boli uložené.');
            return $this->redirectToRoute('admin_hours_index');
        }

        $upcomingSpecial = $specialRepo->findUpcoming();
        $pastSpecial     = $specialRepo->findBy(
            ['date' => null],  // placeholder — replaced below
        );

        // fetch past special hours separately
        $allSpecial = $specialRepo->findAll();
        $pastSpecial = array_filter(
            $allSpecial,
            fn(SpecialHours $s) => $s->getDate() < new \DateTime('today')
        );

        return $this->render('admin/opening_hours/index.html.twig', [
            'standardHours'  => $standardHours,
            'upcomingSpecial' => $upcomingSpecial,
            'pastSpecial'    => array_values($pastSpecial),
        ]);
    }

    #[Route('/special/new', name: 'special_new')]
    public function specialNew(Request $request, EntityManagerInterface $em): Response
    {
        $special = new SpecialHours();
        $form = $this->createForm(SpecialHoursType::class, $special);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->normalizeSpecialHours($special);
            $em->persist($special);
            $em->flush();
            $this->addFlash('success', 'Špeciálne otváracie hodiny boli pridané.');
            return $this->redirectToRoute('admin_hours_index');
        }

        return $this->render('admin/opening_hours/special_form.html.twig', [
            'form'  => $form,
            'title' => 'Pridať špeciálny deň',
        ]);
    }

    #[Route('/special/{id}/edit', name: 'special_edit', requirements: ['id' => '\d+'])]
    public function specialEdit(SpecialHours $special, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(SpecialHoursType::class, $special);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->normalizeSpecialHours($special);
            $em->flush();
            $this->addFlash('success', 'Špeciálne otváracie hodiny boli upravené.');
            return $this->redirectToRoute('admin_hours_index');
        }

        return $this->render('admin/opening_hours/special_form.html.twig', [
            'form'  => $form,
            'title' => 'Upraviť špeciálny deň',
        ]);
    }

    #[Route('/special/{id}/delete', name: 'special_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function specialDelete(SpecialHours $special, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete-special-' . $special->getId(), $request->request->get('_token'))) {
            $em->remove($special);
            $em->flush();
            $this->addFlash('success', 'Špeciálny deň bol vymazaný.');
        }

        return $this->redirectToRoute('admin_hours_index');
    }

    // ── Private helpers ──────────────────────────────────────────────────────

    /**
     * Ensures rows for all 7 days exist; creates missing ones (closed by default).
     *
     * @return array<int, StandardHours>
     */
    private function ensureAllDays(StandardHoursRepository $repo, EntityManagerInterface $em): array
    {
        $indexed = $repo->findAllIndexed();

        for ($day = 1; $day <= 7; $day++) {
            if (!isset($indexed[$day])) {
                $hours = new StandardHours();
                $hours->setDayOfWeek($day);
                $hours->setClosed(true);
                $em->persist($hours);
                $indexed[$day] = $hours;
            }
        }

        $em->flush();
        ksort($indexed);

        return $indexed;
    }

    /**
     * @param array<int, StandardHours> $standardHours
     */
    private function handleStandardPost(Request $request, array $standardHours, EntityManagerInterface $em): void
    {
        $data = $request->request->all('standard');

        foreach ($standardHours as $day => $hours) {
            $row    = $data[$day] ?? [];
            $closed = !empty($row['closed']);

            $hours->setClosed($closed);
            $hours->setNote($row['note'] ?? null ?: null);

            if ($closed) {
                $hours->setOpenFrom(null);
                $hours->setOpenTo(null);
            } else {
                $from = !empty($row['open_from']) ? \DateTime::createFromFormat('H:i', $row['open_from']) : null;
                $to   = !empty($row['open_to'])   ? \DateTime::createFromFormat('H:i', $row['open_to'])   : null;
                $hours->setOpenFrom($from ?: null);
                $hours->setOpenTo($to ?: null);
            }
        }

        $em->flush();
    }

    private function normalizeSpecialHours(SpecialHours $special): void
    {
        if ($special->isClosed()) {
            $special->setOpenFrom(null);
            $special->setOpenTo(null);
        }
    }
}