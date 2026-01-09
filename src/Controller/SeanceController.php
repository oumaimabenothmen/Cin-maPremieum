<?php

namespace App\Controller;

use App\Entity\Seance;
use App\Form\SeanceType;
use App\Repository\SeanceRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/seance')]
final class SeanceController extends AbstractController
{
    // ================= LISTE =================
    #[Route('/', name: 'app_seance_index', methods: ['GET'])]
    public function index(SeanceRepository $seanceRepository): Response
    {
        return $this->render('seance/index.html.twig', [
            'seances' => $seanceRepository->findAll(),
        ]);
    }

    // ================= NOUVELLE SÉANCE =================
  #[Route('/new', name: 'app_seance_new', methods: ['GET', 'POST'])]
public function new(
    Request $request,
    EntityManagerInterface $entityManager
): Response {
    $seance = new Seance();
    $form = $this->createForm(SeanceType::class, $seance);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {

        // ✅ RÉCUPÉRER LA CAPACITÉ DE LA SALLE
        $salle = $seance->getSalle();
        if ($salle) {
            $seance->setNbrePlacesDisponible($salle->getCapacite());
        }

        // Valeur initiale
        $seance->setNbreReservations(0);

        $entityManager->persist($seance);
        $entityManager->flush();

        $this->addFlash('success', 'Séance créée avec succès');

        return $this->redirectToRoute('app_seance_index');
    }

    return $this->render('seance/new.html.twig', [
        'seance' => $seance,
        'form' => $form,
    ]);
}


    // ================= VOIR =================
    #[Route('/{id}', name: 'app_seance_show', methods: ['GET'])]
    public function show(
        Seance $seance,
        ReservationRepository $reservationRepository
    ): Response {
        // Nombre de réservations confirmées
        $confirmedCount = $reservationRepository->count([
            'seance' => $seance,
            'statut' => 'CONFIRMÉE'
        ]);

        return $this->render('seance/show.html.twig', [
            'seance' => $seance,
            'confirmedCount' => $confirmedCount
        ]);
    }

    // ================= MODIFIER =================
    #[Route('/{id}/edit', name: 'app_seance_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Seance $seance,
        EntityManagerInterface $entityManager,
        ReservationRepository $reservationRepository
    ): Response {
        $form = $this->createForm(SeanceType::class, $seance);
        $form->handleRequest($request);

        // 🔒 Calcul automatique des réservations confirmées
        $confirmedCount = $reservationRepository->count([
            'seance' => $seance,
            'statut' => 'CONFIRMÉE'
        ]);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Séance mise à jour');

            return $this->redirectToRoute('app_seance_index');
        }

        return $this->render('seance/edit.html.twig', [
            'seance' => $seance,
            'form' => $form,
            'confirmedCount' => $confirmedCount
        ]);
    }

    // ================= SUPPRIMER =================
    #[Route('/{id}', name: 'app_seance_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Seance $seance,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid(
            'delete'.$seance->getId(),
            $request->request->get('_token')
        )) {
            $entityManager->remove($seance);
            $entityManager->flush();

            $this->addFlash('success', 'Séance supprimée');
        }

        return $this->redirectToRoute('app_seance_index');
    }
}
