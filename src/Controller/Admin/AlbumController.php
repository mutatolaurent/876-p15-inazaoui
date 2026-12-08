<?php

namespace App\Controller\Admin;

use App\Entity\Album;
use App\Form\AlbumType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur pour la gestion des albums dans l'administration.
 */
#[IsGranted('ROLE_ADMIN')]
class AlbumController extends AbstractController
{
    /**
     * Constructeur du contrôleur.
     *
     * @param EntityManagerInterface $em L'EntityManager pour interagir avec la base de données
     */
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * Affiche la liste des albums.
     *
     * @return Response la réponse HTTP contenant la vue de la liste des albums
     */
    #[Route('/admin/album', name: 'admin_album_index')]
    public function index(): Response
    {
        // Récupère tous les albums depuis la base de données
        $albums = $this->em->getRepository(Album::class)->findAll();

        // Rendu de la vue avec la liste des albums
        return $this->render('admin/album/index.html.twig', ['albums' => $albums]);
    }

    /**
     * Ajoute un nouvel album.
     *
     * @param Request $request la requête HTTP contenant les données du formulaire
     *
     * @return Response la réponse HTTP après le traitement du formulaire
     */
    #[Route('/admin/album/add', name: 'admin_album_add')]
    public function add(Request $request): Response
    {
        // Crée un nouvel objet Album et un formulaire associé
        $album = new Album();
        $form = $this->createForm(AlbumType::class, $album);
        $form->handleRequest($request);

        // Vérifie si le formulaire a été soumis et est valide
        if ($form->isSubmitted() && $form->isValid()) {
            // Persiste l'album dans la base de données
            $this->em->persist($album);
            $this->em->flush();

            // Ajoute un message flash pour informer l'utilisateur du résultat de l'action
            $this->addFlash('success', 'L\'album '.$album->getName().' a été ajouté avec succès.');

            // Redirige vers la liste des albums après l'ajout
            return $this->redirectToRoute('admin_album_index');
        }

        // Rendu du formulaire d'ajout d'album
        return $this->render('admin/album/add.html.twig', ['form' => $form->createView()]);
    }

    /**
     * Met à jour un album existant.
     *
     * @param Request $request la requête HTTP contenant les données du formulaire
     * @param int     $id      L'identifiant de l'album à mettre à jour
     *
     * @return Response la réponse HTTP après le traitement du formulaire
     */
    #[Route('/admin/album/update/{id}', name: 'admin_album_update')]
    public function update(Request $request, int $id): Response
    {
        // Récupère l'album à mettre à jour depuis la base de données
        $album = $this->em->getRepository(Album::class)->find($id);
        $form = $this->createForm(AlbumType::class, $album);
        $form->handleRequest($request);

        // Vérifie si le formulaire a été soumis et est valide
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();

            // Ajoute un message flash pour informer l'utilisateur du résultat de l'action
            $this->addFlash('success', 'L\'album '.$album->getName().' a été mis à jour avec succès.');

            // Redirige vers la liste des albums après la mise à jour
            return $this->redirectToRoute('admin_album_index');
        }

        // Rendu du formulaire de mise à jour d'album
        return $this->render('admin/album/update.html.twig', ['form' => $form->createView()]);
    }

    /**
     * Supprime un album existant.
     *
     * @param int     $id      L'identifiant de l'album à supprimer
     * @param Request $request la requête HTTP contenant le jeton CSRF
     *
     * @return Response la réponse HTTP après le traitement de la suppression
     */
    #[Route('/admin/album/delete/{id}', name: 'admin_album_delete')]
    public function delete(int $id, Request $request): Response
    {
        // Récupère l'album à supprimer depuis la base de données
        $media = $this->em->getRepository(Album::class)->find($id);

        // Vérifie si le média existe
        if (!$media instanceof Album) {
            throw $this->createNotFoundException('Album introuvable.');
        }

        // Vérifie la validité du jeton CSRF pour sécuriser l'action de suppression
        $token = $request->request->get('_token');
        $csrfToken = \is_string($token) ? $token : '';

        if (!$this->isCsrfTokenValid('delete-album-'.$media->getId(), $csrfToken)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        // Supprime l'album de la base de données
        $this->em->remove($media);
        $this->em->flush();

        // Ajoute un message flash pour informer l'utilisateur du résultat de l'action
        $this->addFlash('success', 'L\'album a été supprimé avec succès.');

        // Redirige vers la liste des albums après la suppression
        return $this->redirectToRoute('admin_album_index');
    }
}
