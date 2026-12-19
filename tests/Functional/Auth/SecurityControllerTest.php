<?php

namespace App\Tests\Functional\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Classe de test fonctionnel pour le contrôleur de sécurité.
 * Cette classe teste les fonctionnalités liées à l'authentification et à la sécurité de l'application.
 */
final class SecurityControllerTest extends WebTestCase
{
    private const ADMIN_EMAIL = 'admin@test.com';
    private const ADMIN_PASSWORD = 'password';
    private const REVOKED_GUEST_PASSWORD = 'password';

    /**
     * Teste que la page de connexion est accessible et affiche le formulaire de connexion.
     */
    public function testLoginPageDisplaysFormAndCsrfToken(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/login');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Vérifie que le formulaire de connexion est présent et contient un token CSRF et un bouton de soummission
        self::assertGreaterThan(0, $crawler->filter('form')->count());
        self::assertGreaterThan(0, $crawler->filter('input[name="_csrf_token"]')->count());
        self::assertGreaterThan(0, $crawler->filter('button[type="submit"]')->count());
    }

    /**
     * Teste que la connexion échoue avec des identifiants invalides et affiche un message d'erreur.
     */
    public function testLoginFailsWithInvalidCredentials(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/login');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Soumet le formulaire de connexion avec des identifiants invalides
        $form = $crawler->selectButton('Connexion')->form([
            '_username' => self::ADMIN_EMAIL,
            '_password' => 'mauvais_mot_de_passe',
        ]);
        $client->submit($form);

        // Vérifie que l'utilisateur est redirigé vers la page de connexion et que le message d'erreur est affiché
        self::assertResponseRedirects('/login');
        $client->followRedirect();

        // Vérifie que la réponse HTTP est correcte et que le message d'erreur est présent dans le contenu de la page
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        $content = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('Identifiants invalides', $content);
    }

    /**
     * Teste les identifiants du compte révoqué et vérifie que la connexion est refusée.
     */
    public function testRevokedGuestCannotLoginAndAdminStaysProtected(): void
    {
        $client = static::createClient();
        $em = $this->getEntityManager();

        /** @var User|null $revokedGuest */
        $revokedGuest = $em->getRepository(User::class)->findOneBy(['isRevoked' => true]);
        self::assertNotNull($revokedGuest);

        // Effectue une requête GET vers la page de connexion et soumet le formulaire avec les identifiants du compte révoqué
        $crawler = $client->request('GET', '/login');
        $form = $crawler->selectButton('Connexion')->form([
            '_username' => (string) $revokedGuest->getEmail(),
            '_password' => self::REVOKED_GUEST_PASSWORD,
        ]);
        $client->submit($form);

        // Vérifie que l'utilisateur est redirigé vers la page de connexion et que le message d'erreur est affiché
        self::assertResponseRedirects('/login');
        $client->followRedirect();

        // Vérifie que la réponse HTTP est correcte et que le message d'erreur est présent dans le contenu de la page
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        $content = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('Votre accès a été révoqué', $content);

        // Vérifie que l'accès à la route /admin est toujours protégé et redirige vers la page de connexion
        $client->request('GET', '/admin/guest');
        self::assertResponseRedirects('/login');
    }

    /**
     * Test une connexion réussie de l'Admin : soumet des identifiants valides, suit la redirection vers l'espace admin
     * et vérifie que la session authentifiée permet d'accéder à une page protégée (HTTP 200).
     */
    public function testAdminCanLoginAndAccessProtectedArea(): void
    {
        $client = static::createClient();

        // Effectue une requête GET vers la page de connexion et soumet le formulaire avec les identifiants du compte Admin
        $crawler = $client->request('GET', '/login');
        $form = $crawler->selectButton('Connexion')->form([
            '_username' => self::ADMIN_EMAIL,
            '_password' => self::ADMIN_PASSWORD,
        ]);
        $client->submit($form);

        // Vérifie que l'utilisateur est redirigé vers la page d'accueil après une connexion réussie
        self::assertTrue($client->getResponse()->isRedirect());
        $client->followRedirect();
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Vérifie que l'accès à la route /admin retourne un code HTTP 404 (Not Found) car cette route n'existe pas
        $client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        // Vérifie que l'accès à la route /admin/guest est autorisé et retourne un code HTTP 200
        $client->request('GET', '/admin/guest');
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
    }

    /**
     * Test de Déconnexion (/logout) : une fois connecté, appelle /logout (ou clique sur le lien de déconnexion),
     * suit la redirection et vérifie que l'utilisateur n'est plus authentifié (un accès ultérieur à /admin redirige vers /login).
     */
    public function testLogoutLogsOutUserAndRedirectsToLogin(): void
    {
        $client = static::createClient();

        // Effectue une requête GET vers la page de connexion et soumet le formulaire avec les identifiants du compte Admin
        $crawler = $client->request('GET', '/login');
        $form = $crawler->selectButton('Connexion')->form([
            '_username' => self::ADMIN_EMAIL,
            '_password' => self::ADMIN_PASSWORD,
        ]);
        $client->submit($form);
        $client->followRedirect();

        // Vérifie que l'accès à la route /admin/logout redirige vers la page de connexion après la déconnexion
        $client->request('GET', '/logout');
        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Vérifie que l'accès à la route /admin/guest redirige vers la page de connexion après la déconnexion
        $client->request('GET', '/admin/guest');
        self::assertResponseRedirects('/login');
    }

    /**
     * Teste que si on envoie un mauvais jeton CSRF, la tentative de connexion échoue.
     */
    public function testLoginFailsWithInvalidCsrfToken(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/login');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Crée le formulaire de connexion avec un jeton CSRF invalide
        $form = $crawler->selectButton('Connexion')->form([
            '_username' => self::ADMIN_EMAIL,
            '_password' => self::ADMIN_PASSWORD,
        ]);

        // Remplace le jeton CSRF valide du formulaire par une valeur invalide
        $form['_csrf_token'] = 'mauvais_jeton_csrf';

        // Soumet le formulaire avec le jeton CSRF invalide
        $client->submit($form);

        // Vérifie que l'utilisateur est redirigé vers la page de connexion et que le message d'erreur est affiché
        self::assertResponseRedirects('/login');
        $client->followRedirect();

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        $content = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('Jeton CSRF invalide', $content);
    }

    /**
     * Teste qu'un invité non révoqué (ROLE_USER, sans ROLE_ADMIN) connecté n'a pas accès aux routes d'administration.
     */
    public function testActiveGuestIsForbiddenFromAdminRoutes(): void
    {
        $client = static::createClient();

        $em = $this->getEntityManager();

        // Récupère un invité actif (non révoqué) depuis la base de données
        $activeGuestSummaries = $em->getRepository(User::class)->findGuestSummaries(1, 0, true);
        self::assertNotEmpty($activeGuestSummaries);
        $activeGuest = $em->getRepository(User::class)->find($activeGuestSummaries[0]->getId());
        self::assertNotNull($activeGuest);

        // Connecte l'invité actif au client
        $client->loginUser($activeGuest);
        $client->request('GET', '/admin/guest');

        // Vérifie que l'accès à la route /admin/guest est interdit pour un invité actif (HTTP 403)
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    /**
     * Récupère l'EntityManager pour interagir avec la base de données.
     *
     * @return EntityManagerInterface L'EntityManager pour interagir avec la base de données
     */
    private function getEntityManager(): EntityManagerInterface
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        return $em;
    }
}
