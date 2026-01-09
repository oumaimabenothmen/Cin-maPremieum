<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/reservations')]
#[IsGranted('ROLE_ADMIN')]
class ReservationAdminController extends AbstractController
{
    #[Route('', name: 'admin_reservation_index', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository): Response
    {
        return $this->render('admin/index.html.twig', [
            'reservations' => $reservationRepository->findBy([], ['dateReservation' => 'DESC']),
        ]);
    }

   #[Route('/{id}/confirm', name: 'admin_reservation_confirm', methods: ['POST'])]
public function confirm(Reservation $reservation, EntityManagerInterface $em): Response
{
    if ($reservation->getStatut() !== 'EN_ATTENTE' && $reservation->getStatut() !== 'EN ATTENTE') {
        $this->addFlash('warning', 'Réservation déjà traitée');
        return $this->redirectToRoute('admin_reservation_index');
    }

    // Confirmer la réservation (le ticket sera généré lors du paiement)
    $reservation->setStatut('CONFIRMÉE');
    // Ne pas générer le ticket ici, il sera généré lors du paiement

    $em->flush();

    $this->addFlash('success', 'Réservation confirmée. Le ticket sera généré lors du paiement.');
    return $this->redirectToRoute('admin_reservation_index');
}


    #[Route('/{id}/reject', name: 'admin_reservation_reject', methods: ['POST'])]
public function reject(Reservation $reservation, EntityManagerInterface $em): Response
{
    if ($reservation->getStatut() !== 'EN_ATTENTE') {
        $this->addFlash('warning', 'Réservation déjà traitée');
        return $this->redirectToRoute('admin_reservation_index');
    }

    $reservation->setStatut('REFUSÉE');
    $reservation->setNumeroTicket(null);

    $em->flush();

    $this->addFlash('danger', 'Réservation refusée');
    return $this->redirectToRoute('admin_reservation_index');
}

}
