<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Seance;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reservation')]
#[IsGranted('ROLE_CLIENT')]
class ReservationController extends AbstractController
{
    // ================= MES RÉSERVATIONS =================
    #[Route('/', name: 'app_reservation_index', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository): Response
    {
        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservationRepository->findBy(
                ['client' => $this->getUser()],
                ['dateReservation' => 'DESC']
            ),
        ]);
    }

    // ================= NOUVELLE RÉSERVATION =================
  #[Route('/new/{id}', name: 'app_reservation_new', methods: ['GET', 'POST'])]
public function new(
    Seance $seance,
    Request $request,
    EntityManagerInterface $em
): Response {

    // ⛔ Bloquer séance passée
    if ($seance->getDateDebut() < new \DateTime()) {
        $this->addFlash('danger', '⛔ Cette séance est déjà passée.');
        return $this->redirectToRoute('app_film_show', [
            'id' => $seance->getFilm()->getId()
        ]);
    }

    $reservation = new Reservation();
    $reservation->setSeance($seance);
    $reservation->setClient($this->getUser());
    $reservation->setDateReservation(new \DateTime());

    // ✅ STATUT PAR DÉFAUT
    $reservation->setStatut('EN ATTENTE');

    // ❌ PAS DE TICKET ICI
    $reservation->setNumeroTicket(null);

    if ($request->isMethod('POST')) {
        $nbrPlaces = (int) $request->request->get('nbrPlaces');

        $placesDispo = $seance->getNbrePlacesDisponible()
            - $seance->getNbreReservations();

        if ($nbrPlaces <= 0 || $nbrPlaces > $placesDispo) {
            $this->addFlash('danger', 'Nombre de places invalide.');
        } else {
            $reservation->setNbrPlaces($nbrPlaces);

            // ⚠️ NE PAS incrémenter les réservations AVANT confirmation admin
            // $seance->setNbreReservations(...)

            $em->persist($reservation);
            $em->flush();

            $this->addFlash(
                'success',
                '🎟 Réservation créée. En attente de confirmation.'
            );

            return $this->redirectToRoute('app_reservation_index');
        }
    }

    return $this->render('reservation/new.html.twig', [
        'seance' => $seance,
    ]);
}



















    // ================= VOIR =================
    #[Route('/{id}', name: 'app_reservation_show', methods: ['GET'])]
    public function show(Reservation $reservation): Response
    {
        if ($reservation->getClient() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('reservation/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    // ================= ANNULER =================
    #[Route('/{id}/delete', name: 'app_reservation_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Reservation $reservation,
        EntityManagerInterface $em
    ): Response {
        if ($reservation->getClient() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // ❌ Impossible si confirmée
        if ($reservation->getStatut() === 'CONFIRMÉE') {
            $this->addFlash(
                'danger',
                'Impossible d’annuler une réservation confirmée.'
            );
            return $this->redirectToRoute('app_reservation_index');
        }

        if ($this->isCsrfTokenValid(
            'delete'.$reservation->getId(),
            $request->request->get('_token')
        )) {
            $reservation->setStatut('ANNULÉE');
            $em->flush();

            $this->addFlash('success', 'Réservation annulée.');
        }

        return $this->redirectToRoute('app_reservation_index');
    }
}
