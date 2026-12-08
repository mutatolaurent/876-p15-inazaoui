<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Contrôleur pour la gestion de la sécurité dans l'administration.
 * Ce contrôleur fournit des actions pour la connexion et la déconnexion des utilisateurs.
 */
class SecurityController extends AbstractController
{
    /**
     * Route de connexion des utilisateurs.
     *
     * @param AuthenticationUtils $authenticationUtils Utilitaire pour gérer l'authentification
     *
     * @return Response La réponse HTTP contenant la vue du formulaire de connexion
     */
    #[Route('/login', name: 'admin_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Récupère l'erreur de connexion précédente, le cas échéant
        $error = $authenticationUtils->getLastAuthenticationError();

        // Récupère le dernier nom d'utilisateur saisi par l'utilisateur pour pré-remplir le formulaire de connexion
        $lastUsername = $authenticationUtils->getLastUsername();

        // Rend la vue du formulaire de connexion avec les informations nécessaires
        return $this->render('admin/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    /**
     * Route de déconnexion des utilisateurs.
     */
    #[Route('/logout', name: 'admin_logout')]
    public function logout(): never
    {
        throw new \LogicException('Cette méthode est interceptée par le firewall (voir security.yaml).');
    }
}
