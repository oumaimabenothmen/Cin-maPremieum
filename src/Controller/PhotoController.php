<?php

namespace App\Controller;

use App\Entity\Photo;
use App\Form\PhotoType;
use App\Repository\PhotoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/photo')]
#[IsGranted('ROLE_ADMIN')]
final class PhotoController extends AbstractController
{
    // ================= LISTE =================
    #[Route('/', name: 'app_photo_index', methods: ['GET'])]
    public function index(PhotoRepository $photoRepository): Response
    {
        return $this->render('photo/index.html.twig', [
            'photos' => $photoRepository->findAll(),
        ]);
    }

    // ================= AJOUT =================
    #[Route('/new', name: 'app_photo_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $photo = new Photo();
        $form = $this->createForm(PhotoType::class, $photo);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($photo);
            $em->flush();

            $this->addFlash('success', '📸 Photo ajoutée');

            return $this->redirectToRoute('app_photo_index');
        }

        return $this->render('photo/new.html.twig', [
            'photo' => $photo,
            'form' => $form->createView(),
        ]);
    }

    // ================= VOIR =================
    #[Route('/{id}/show', name: 'app_photo_show', methods: ['GET'])]
    public function show(Photo $photo): Response
    {
        return $this->render('photo/show.html.twig', [
            'photo' => $photo,
        ]);
    }

    // ================= MODIFIER =================
    #[Route('/{id}/edit', name: 'app_photo_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Photo $photo,
        EntityManagerInterface $em
    ): Response {
        $form = $this->createForm(PhotoType::class, $photo);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', '✏️ Photo modifiée');

            return $this->redirectToRoute('app_photo_index');
        }

        return $this->render('photo/edit.html.twig', [
            'photo' => $photo,
            'form' => $form->createView(),
        ]);
    }

    // ================= SUPPRIMER =================
    #[Route('/{id}/delete', name: 'app_photo_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Photo $photo,
        EntityManagerInterface $em
    ): Response {
        if ($this->isCsrfTokenValid(
            'delete_photo'.$photo->getId(),
            $request->request->get('_token')
        )) {
            // 🗑 supprimer le fichier
            $filePath = $this->getParameter('uploads_directory').'/'.$photo->getImagePath();
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            // 🗑 supprimer DB
            $em->remove($photo);
            $em->flush();

            $this->addFlash('success', '🗑 Photo supprimée');
        }

        return $this->redirectToRoute('app_photo_index');
    }
}
