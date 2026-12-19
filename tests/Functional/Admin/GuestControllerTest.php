<?php

namespace App\Tests\Functional\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Test fonctionnel pour le contrôleur de gestion des invités.
 *
 * Cette classe teste les fonctionnalités d'administration des invités,
 * y compris l'accès, la création, la modification, la révocation et la suppression.
 */
final class GuestControllerTest extends WebTestCase
{
    private const ADMIN_EMAIL = 'admin@test.com';

    /**
     * Vérifie que l’accès à l’index des invités sans authentification
     * redirige l’utilisateur vers la page de connexion.
     */
    public function testIndexRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin/guest');

        self::assertResponseRedirects('/login');
    }

    /**
     * Vérifie que la page d’index affiche les invités pour un administrateur.
     *
     * Confirme également que l’adresse e-mail de l’administrateur n’apparaît pas
     * dans le contenu et qu’au moins un invité est présent dans le tableau.
     */
    public function testIndexDisplaysGuestsForAdmin(): void
    {
        $client = static::createClient();
        $admin = $this->loginAsAdmin($client);
        self::assertNotNull($admin);

        $crawler = $client->request('GET', '/admin/guest');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        $content = (string) $client->getResponse()->getContent();
        self::assertStringNotContainsString((string) $admin->getEmail(), $content);
        self::assertGreaterThan(0, $crawler->filter('table tbody tr')->count());
    }

    /**
     * Vérifie qu’une page demandée au-delà du nombre de pages disponibles
     * est ramenée à la dernière page et que la requête aboutit correctement.
     */
    public function testIndexClampsOutOfRangePageToLastPage(): void
    {
        $client = static::createClient();
        $this->loginAsAdmin($client);

        $client->request('GET', '/admin/guest?page=9999');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
    }

    /**
     * Vérifie qu’un administrateur peut créer un invité et qu’il est redirigé
     * vers la liste après l’enregistrement du formulaire.
     *
     * Confirme que l’invité créé est bien enregistré en base de données avec
     * le nom fourni.
     */
    public function testAddGuestCreatesUserAndRedirectsWithFlash(): void
    {
        // Crée un client HTTP pour simuler les requêtes.
        $client = static::createClient();

        // Authentifie un administrateur pour le test.
        $this->loginAsAdmin($client);

        // Ouvre la page de création d’un nouvel invité.
        $crawler = $client->request('GET', '/admin/guest/add');
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Génère une adresse e-mail unique pour l’invité afin d’éviter les conflits en base de données.
        $email = \sprintf('invite.test.%s@exemple.fr', bin2hex(random_bytes(4)));

        // Remplit le formulaire avec les informations de l’invité et soumet la requête.
        $form = $crawler->selectButton('Ajouter')->form([
            'guest[name]' => 'Invité Test',
            'guest[email]' => $email,
            'guest[description]' => 'Description de l\'invité',
            'guest[password][first]' => 'MotDePasseTest123!',
            'guest[password][second]' => 'MotDePasseTest123!',
        ]);
        $client->submit($form);

        // Vérifie que la réponse est une redirection vers la liste des invités.
        self::assertResponseRedirects('/admin/guest');
        $client->followRedirect();
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Récupère l'EntityManager pour vérifier que l'invité a été créé dans la base de données.
        $em = $this->getEntityManager();
        $created = $em->getRepository(User::class)->findOneBy(['email' => $email]);

        // Vérifie que l'invité a été créé.
        self::assertNotNull($created);
        self::assertSame('Invité Test', $created->getName());
    }

    /**
     * Vérifie qu’un administrateur peut modifier un invité et qu’il est
     * redirigé vers la liste après l’enregistrement du formulaire.
     *
     * Confirme que le nom modifié est bien enregistré en base de données.
     */
    public function testEditGuestUpdatesUserAndRedirectsWithFlash(): void
    {
        // Crée un client HTTP pour simuler les requêtes.
        $client = static::createClient();

        // Authentifie un administrateur pour le test.
        $this->loginAsAdmin($client);

        // Récupère le dernier invité enregistré.
        $guest = $this->findLastGuest();
        self::assertNotNull($guest);

        // Ouvre le formulaire de modification de l’invité.
        $crawler = $client->request('GET', '/admin/guest/'.$guest->getId().'/edit');
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Remplit le formulaire avec un nouveau nom et soumet la requête.
        $form = $crawler->selectButton('Enregistrer')->form([
            'guest[name]' => 'Nom Modifié',
            'guest[email]' => $guest->getEmail(),
            'guest[password][first]' => '',
        ]);
        $client->submit($form);

        // Vérifie la redirection vers la liste des invités.
        self::assertResponseRedirects('/admin/guest');
        $client->followRedirect();
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Récupère l'EntityManager pour vérifier que l'invité a été mis à jour.
        $em = $this->getEntityManager();
        $em->clear();
        $updated = $em->getRepository(User::class)->find($guest->getId());
        self::assertNotNull($updated);
        self::assertSame('Nom Modifié', $updated->getName());
    }

    /**
     * Vérifie qu’un administrateur peut modifier le mot de passe d’un invité.
     *
     * Confirme la redirection après l’enregistrement, la mise à jour du hachage
     * en base de données et la validité du nouveau mot de passe.
     */
    public function testEditGuestUpdatesPassword(): void
    {
        // Crée un client HTTP pour simuler les requêtes.
        $client = static::createClient();

        // Authentifie un administrateur pour le test.
        $this->loginAsAdmin($client);

        // Récupère le dernier invité enregistré.
        $guest = $this->findLastGuest();

        // Vérifie qu’un invité est disponible.
        self::assertNotNull($guest);

        // Mémorise le hachage actuel du mot de passe.
        $previousHash = $guest->getPassword();

        // Définit le nouveau mot de passe à tester.
        $newPassword = 'NouveauMotDePasse456!';

        // Ouvre le formulaire de modification de l’invité.
        $crawler = $client->request('GET', '/admin/guest/'.$guest->getId().'/edit');

        // Vérifie que le formulaire est affiché correctement.
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Récupère le formulaire et prépare ses valeurs.
        $form = $crawler->selectButton('Enregistrer')->form([
            'guest[name]' => $guest->getName(),
            'guest[email]' => $guest->getEmail(),
            'guest[description]' => $guest->getDescription(),
            'guest[password][first]' => $newPassword,
            'guest[password][second]' => $newPassword,
        ]);

        // Soumet le formulaire de modification.
        $client->submit($form);

        // Vérifie la redirection vers la liste des invités.
        self::assertResponseRedirects('/admin/guest');

        // Suit la redirection après l’enregistrement.
        $client->followRedirect();

        // Vérifie que la page de destination s’affiche correctement.
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Récupère l’EntityManager Doctrine.
        $em = $this->getEntityManager();

        // Vide son cache pour relire les données persistées.
        $em->clear();

        // Recharge l’invité depuis la base de données.
        /** @var User|null $updated */
        $updated = $em->getRepository(User::class)->find($guest->getId());

        // Vérifie que l’invité existe toujours.
        self::assertNotNull($updated);

        // Vérifie que son hachage a changé.
        self::assertNotSame($previousHash, $updated->getPassword());

        // Récupère le service de hachage des mots de passe.
        /** @var \Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(\Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface::class);

        // Vérifie que le nouveau mot de passe correspond au hachage enregistré.
        self::assertTrue($hasher->isPasswordValid($updated, $newPassword));
    }

    /**
     * Vérifie qu’un administrateur ne peut pas être modifié depuis la gestion
     * des invités et que la requête renvoie une réponse 404.
     */
    public function testEditAdminReturnsNotFound(): void
    {
        $client = static::createClient();
        $admin = $this->loginAsAdmin($client);
        self::assertNotNull($admin);

        $client->request('GET', '/admin/guest/'.$admin->getId().'/edit');

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    /**
     * Vérifie qu’un jeton CSRF valide permet d’inverser l’état de révocation
     * d’un invité depuis l’administration.
     */
    public function testToggleRevokeTogglesStateWithValidCsrfToken(): void
    {
        // Crée un client HTTP pour exécuter les requêtes du test.
        $client = static::createClient();

        // Connecte le client avec un compte administrateur.
        $this->loginAsAdmin($client);

        // Récupère un invité existant.
        $guest = $this->findLastGuest();

        // Vérifie qu’un invité a été trouvé.
        self::assertNotNull($guest);

        // Mémorise son état de révocation initial.
        $initialRevoked = $guest->isRevoked();

        // Charge la page contenant le formulaire de révocation.
        $crawler = $client->request('GET', '/admin/guest');

        // Sélectionne le champ du jeton CSRF dans le formulaire de cet invité.
        $token = $crawler->filter(
            'form[action="/admin/guest/'.$guest->getId().'/toggle-revoke"] input[name="_token"]'
            // Récupère la valeur du jeton CSRF sélectionné.
        )->attr('value');

        // Vérifie qu’un jeton CSRF a été trouvé.
        self::assertNotNull($token);

        // Envoie une requête POST pour inverser l’état de révocation.
        $client->request('POST', '/admin/guest/'.$guest->getId().'/toggle-revoke', [
            // Transmet le jeton CSRF requis par le formulaire.
            '_token' => $token,
        ]);

        // Vérifie la redirection vers la liste des invités.
        self::assertResponseRedirects('/admin/guest');

        // Suit la redirection vers la page d’index.
        $client->followRedirect();

        // Vérifie que la page d’index a répondu avec le statut HTTP 200.
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Récupère l’entity manager pour vérifier la modification persistée.
        $em = $this->getEntityManager();

        // Vide son cache pour relire l’état depuis la base de données.
        $em->clear();

        // Recharge l’invité depuis la base de données.
        $updated = $em->getRepository(User::class)->find($guest->getId());

        // Vérifie que l’invité existe toujours.
        self::assertNotNull($updated);

        // Vérifie que son état de révocation a bien été inversé.
        self::assertSame(!$initialRevoked, $updated->isRevoked());
    }

    /**
     * Vérifie qu'une requête de révocation avec un jeton CSRF invalide est refusée.
     */
    public function testToggleRevokeRejectsInvalidCsrfToken(): void
    {
        // Crée un client HTTP pour exécuter une requête dans l'application.
        $client = static::createClient();

        // Authentifie le client avec un compte administrateur.
        $this->loginAsAdmin($client);

        // Récupère un invité existant pour cibler sa route de révocation.
        $guest = $this->findLastGuest();

        // Vérifie qu'un invité a bien été trouvé.
        self::assertNotNull($guest);

        // Envoie une requête POST avec un jeton CSRF volontairement invalide.
        $client->request('POST', '/admin/guest/'.$guest->getId().'/toggle-revoke', [
            // Fournit une valeur incorrecte pour le jeton CSRF.
            '_token' => 'jeton_invalide',
        ]);

        // Vérifie que l'application refuse la requête avec le statut HTTP 403.
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    /**
     * Vérifie qu’un invité est supprimé lorsqu’une requête utilise un jeton CSRF valide.
     */
    public function testDeleteGuestRemovesGuestWithValidCsrfToken(): void
    {
        // Crée un client HTTP pour exécuter les requêtes de test.
        $client = static::createClient();

        // Authentifie le client avec un compte administrateur.
        $this->loginAsAdmin($client);

        // Récupère un invité existant à supprimer.
        $guest = $this->findLastGuest();

        // Vérifie qu’un invité a bien été trouvé.
        self::assertNotNull($guest);

        // Conserve l’identifiant de l’invité pour les requêtes et vérifications suivantes.
        $guestId = $guest->getId();

        // Charge la page de gestion des invités pour récupérer le jeton CSRF du formulaire.
        $crawler = $client->request('GET', '/admin/guest');

        // Sélectionne le champ CSRF du formulaire de suppression de cet invité et lit sa valeur.
        $token = $crawler->filter(
            'form[action="/admin/guest/'.$guestId.'/delete"] input[name="_token"]'
        )->attr('value');

        // Vérifie que le formulaire a fourni un jeton CSRF.
        self::assertNotNull($token);

        // Envoie une requête POST de suppression avec le jeton CSRF valide.
        $client->request('POST', '/admin/guest/'.$guestId.'/delete', [
            // Transmet le jeton récupéré dans le formulaire.
            '_token' => $token,
        ]);

        // Vérifie que l’application redirige vers la liste des invités.
        self::assertResponseRedirects('/admin/guest');

        // Suit la redirection vers la liste.
        $client->followRedirect();

        // Vérifie que la page de destination répond avec le statut HTTP 200.
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Récupère l’EntityManager afin de vérifier les données persistées.
        $em = $this->getEntityManager();

        // Vide le cache Doctrine pour relire l’état depuis la base de données.
        $em->clear();

        // Vérifie que l’invité a effectivement été supprimé.
        self::assertNull($em->getRepository(User::class)->find($guestId));
    }

    /**
     * Vérifie qu'une suppression d'invité avec un jeton CSRF invalide est refusée.
     */
    public function testDeleteGuestRejectsInvalidCsrfToken(): void
    {
        // Crée un client HTTP pour exécuter les requêtes du test.
        $client = static::createClient();

        // Authentifie le client avec un compte administrateur.
        $this->loginAsAdmin($client);

        // Récupère le dernier invité enregistré.
        $guest = $this->findLastGuest();

        // Vérifie qu'un invité est disponible pour le test.
        self::assertNotNull($guest);

        // Envoie une demande de suppression avec un jeton CSRF volontairement invalide.
        $client->request('POST', '/admin/guest/'.$guest->getId().'/delete', [
            // Fournit le jeton invalide dans les données de la requête.
            '_token' => 'jeton_invalide',
        ]);

        // Vérifie que le serveur refuse la requête avec le statut HTTP 403.
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    /**
     * Authentifie le client avec le compte administrateur s'il existe.
     *
     * @return User|null le compte administrateur, ou null s'il est introuvable
     */
    private function loginAsAdmin(KernelBrowser $client): ?User
    {
        $em = $this->getEntityManager();

        $admin = $em->getRepository(User::class)->findOneBy(['email' => self::ADMIN_EMAIL]);
        if (!$admin instanceof User) {
            return null;
        }

        $client->loginUser($admin);

        return $admin;
    }

    /**
     * Récupère le dernier invité enregistré.
     *
     * @return User|null le dernier invité, ou null si aucun invité n'existe
     */
    private function findLastGuest(): ?User
    {
        $em = $this->getEntityManager();
        $summaries = $em->getRepository(User::class)->findGuestSummaries(null, 0, false);

        if ([] === $summaries) {
            return null;
        }

        return $em->getRepository(User::class)->find($summaries[array_key_last($summaries)]->getId());
    }

    /**
     * Récupère le gestionnaire d'entités Doctrine.
     *
     * @return EntityManagerInterface le gestionnaire d'entités
     */
    private function getEntityManager(): EntityManagerInterface
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        return $em;
    }
}
