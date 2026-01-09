<?php

namespace App\Controller;

use App\Entity\Film;
use App\Entity\Photo;
use App\Form\FilmType;
use App\Repository\FilmRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/film')]
final class FilmController extends AbstractController
{
    // ================= LISTE =================
    #[Route('/', name: 'app_film_index', methods: ['GET'])]
    public function index(FilmRepository $filmRepository): Response
    {
        return $this->render('film/index.html.twig', [
            'films' => $filmRepository->findAll(),
        ]);
    }

    // ================= CREATE =================
    #[Route('/new', name: 'app_film_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $film = new Film();
        $form = $this->createForm(FilmType::class, $film);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile|null $photoFile */
            $photoFile = $form->get('photoFile')->getData();

            if ($photoFile) {
                $filename = uniqid().'.'.$photoFile->guessExtension();
                $photoFile->move(
                    $this->getParameter('uploads_directory'),
                    $filename
                );

                $photo = new Photo();
                $photo->setImagePath($filename);
                $photo->setFilm($film);

                $em->persist($photo);
            }

            $em->persist($film);
            $em->flush();

            return $this->redirectToRoute('app_film_index');
        }

        return $this->render('film/new.html.twig', [
            'film' => $film,
            'form' => $form,
        ]);
    }

    // ================= SHOW =================
    #[Route('/{id}', name: 'app_film_show', methods: ['GET'])]
    public function show(Film $film): Response
    {
        return $this->render('film/show.html.twig', [
            'film' => $film,
            'photos' => $film->getPhotos(),
            'seances' => $film->getSeances(),
        ]);
    }

    // ================= EDIT =================
    #[Route('/{id}/edit', name: 'app_film_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Film $film, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(FilmType::class, $film);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile|null $photoFile */
            $photoFile = $form->get('photoFile')->getData();

            if ($photoFile) {
                $filename = uniqid().'.'.$photoFile->guessExtension();
                $photoFile->move(
                    $this->getParameter('uploads_directory'),
                    $filename
                );

                $photo = new Photo();
                $photo->setImagePath($filename);
                $photo->setFilm($film);

                $em->persist($photo);
            }

            $em->flush();

            return $this->redirectToRoute('app_film_index');
        }

        return $this->render('film/edit.html.twig', [
            'film' => $film,
            'form' => $form,
        ]);
    }

    // ================= DELETE =================
    #[Route('/{id}/delete', name: 'app_film_delete', methods: ['POST'])]
    public function delete(Request $request, Film $film, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$film->getId(), $request->request->get('_token'))) {
            $em->remove($film);
            $em->flush();
        }

        return $this->redirectToRoute('app_film_index');
    }
}
