<?php

namespace App\Controller;

use App\Entity\Salle;
use App\Repository\SalleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/salles')]
#[IsGranted('ROLE_ADMIN')]
class SalleAdminController extends AbstractController
{
    #[Route('', name: 'admin_salle_index')]
    public function index(SalleRepository $repo): Response
    {
        return $this->render('admin/salle/index.html.twig', [
            'salles' => $repo->findAll(),
        ]);
    }

    #[Route('/new', name: 'admin_salle_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $salle = new Salle();

        if ($request->isMethod('POST')) {
            $salle->setNom($request->request->get('nom'));
            $salle->setCapacite((int) $request->request->get('capacite'));

            $em->persist($salle);
            $em->flush();

            $this->addFlash('success', 'Salle ajoutée');
            return $this->redirectToRoute('admin_salle_index');
        }

        return $this->render('admin/salle/new.html.twig');
    }
}
