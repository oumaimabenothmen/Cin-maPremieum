<?php

namespace App\Controller;

use App\Entity\Paiement;
use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/paiement')]
#[IsGranted('ROLE_CLIENT')]
class PaiementController extends AbstractController
{
    // ================= PAGE DE PAIEMENT =================
    #[Route('/{id}', name: 'app_paiement_new', methods: ['GET', 'POST'])]
    public function new(
        Reservation $reservation,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        // Vérifier que la réservation appartient à l'utilisateur connecté
        if ($reservation->getClient() !== $this->getUser()) {
            $this->addFlash('danger', 'Accès non autorisé.');
            return $this->redirectToRoute('app_reservation_index');
        }

        // Vérifier que la réservation n'a pas déjà été payée
        if ($reservation->getPaiement() && $reservation->getPaiement()->getStatut() === 'PAYE') {
            $this->addFlash('warning', 'Cette réservation a déjà été payée.');
            return $this->redirectToRoute('app_reservation_index');
        }

        // Calculer le montant (exemple: 10€ par place)
        $prixParPlace = 10.00;
        $montant = $reservation->getNbrPlaces() * $prixParPlace;

        if ($request->isMethod('POST')) {
            $methodePaiement = $request->request->get('methodePaiement');

            // Créer le paiement
            $paiement = new Paiement();
            $paiement->setReservation($reservation);
            $paiement->setMontant((string)$montant);
            $paiement->setMethodePaiement($methodePaiement);
            $paiement->setDatePaiement(new \DateTime());
            $paiement->setNumeroTransaction('TXN-' . strtoupper(uniqid()));
            
            // Simuler un paiement réussi (dans un vrai système, on appellerait une API de paiement)
            $paiement->setStatut('PAYE');

            // Générer le numéro de ticket automatiquement lors du paiement
            $numeroTicket = 'TKT-' . strtoupper(uniqid());
            $reservation->setNumeroTicket($numeroTicket);
            
            // Confirmer automatiquement la réservation si elle était en attente
            if ($reservation->getStatut() === 'EN ATTENTE' || $reservation->getStatut() === 'EN_ATTENTE') {
                $reservation->setStatut('CONFIRMÉE');
            }

            $em->persist($paiement);
            $em->flush();

            // Rediriger vers une page de confirmation avec le ticket
            return $this->redirectToRoute('app_paiement_success', [
                'id' => $reservation->getId()
            ]);
        }

        return $this->render('paiement/new.html.twig', [
            'reservation' => $reservation,
            'montant' => $montant,
        ]);
    }

    // ================= HISTORIQUE DES PAIEMENTS =================
    #[Route('/', name: 'app_paiement_index', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository): Response
    {
        $reservations = $reservationRepository->findBy(
            ['client' => $this->getUser()],
            ['dateReservation' => 'DESC']
        );

        // Filtrer les réservations avec paiement
        $reservationsAvecPaiement = array_filter($reservations, function($reservation) {
            return $reservation->getPaiement() !== null;
        });

        return $this->render('paiement/index.html.twig', [
            'reservations' => $reservationsAvecPaiement,
        ]);
    }

    // ================= CONFIRMATION DE PAIEMENT =================
    #[Route('/success/{id}', name: 'app_paiement_success', methods: ['GET'])]
    public function success(Reservation $reservation): Response
    {
        // Vérifier que la réservation appartient à l'utilisateur connecté
        if ($reservation->getClient() !== $this->getUser()) {
            $this->addFlash('danger', 'Accès non autorisé.');
            return $this->redirectToRoute('app_reservation_index');
        }

        // Vérifier que le paiement a été effectué
        if (!$reservation->getPaiement() || $reservation->getPaiement()->getStatut() !== 'PAYE') {
            $this->addFlash('warning', 'Aucun paiement trouvé pour cette réservation.');
            return $this->redirectToRoute('app_reservation_index');
        }

        return $this->render('paiement/success.html.twig', [
            'reservation' => $reservation,
        ]);
    }
}
