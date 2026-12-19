<?php

namespace App\Tests\Functional\Admin;

use App\Entity\Album;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Teste les fonctionnalités du contrôleur d'administration des albums.
 * Cette classe contient des tests fonctionnels pour vérifier le comportement du contrôleur d'administration des albums.
 */
final class AlbumControllerTest extends WebTestCase
{
    private const ADMIN_EMAIL = 'admin@test.com';

    /**
     * Teste que l'accès à la page d'index des albums nécessite une authentification.
     */
    public function testIndexAlbumRequiresAuthentication(): void
    {
        // Crée un client pour simuler les requêtes HTTP
        $client = static::createClient();
        $client->request('GET', '/admin/album');

        self::assertResponseRedirects('/login');
    }

    /**
     * Teste que l'accès à la page d'index des albums est refusé aux utilisateurs non administrateurs.
     */
    public function testIndexDeniesAccessToNonAdminUser(): void
    {
        // Crée un client pour simuler les requêtes HTTP
        $client = static::createClient();

        // Récupère le premier utilisateur invité pour tester l'accès
        $guest = $this->findFirstGuest();
        self::assertNotNull($guest);

        // Connecte le client en tant qu'utilisateur invité et tente d'accéder à la page d'index des albums
        $client->loginUser($guest);
        $client->request('GET', '/admin/album');

        // Vérifie que la réponse est un code HTTP 403 Forbidden, indiquant que l'accès est refusé
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    /**
     * Teste que l'accès à la page d'index des albums est autorisé aux administrateurs.
     */
    public function testIndexDisplaysAlbumsForAdmin(): void
    {
        // Crée un client et se connecte en tant qu'administrateur
        $client = static::createClient();
        $this->loginAsAdmin($client);

        // Accède à la page d'index des albums
        $client->request('GET', '/admin/album');

        // Vérifie que la réponse est OK (code HTTP 200)
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
    }

    /**
     * Teste que l'ajout d'un album crée bien l'entité et redirige avec un message flash.
     */
    public function testAddAlbumCreatesEntityAndRedirectsWithFlash(): void
    {
        // Crée un client et se connecte en tant qu'administrateur
        $client = static::createClient();
        $this->loginAsAdmin($client);

        // Accède à la page d'ajout d'album et soumet le formulaire avec un nom d'album aléatoire
        $crawler = $client->request('GET', '/admin/album/add');
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Génère un nom d'album unique pour le test
        $albumName = 'Album Test '.bin2hex(random_bytes(4));

        // Remplit et soumet le formulaire d'ajout d'album
        $form = $crawler->filter('form')->first()->form([
            'album[name]' => $albumName,
        ]);
        $client->submit($form);

        // Vérifie que la réponse est une redirection vers la liste des albums et suit la redirection
        self::assertResponseRedirects('/admin/album');
        $client->followRedirect();

        // Vérifie que la réponse finale est OK
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Récupère l'EntityManager pour vérifier que l'album a été créé dans la base de données
        $em = $this->getEntityManager();
        $em->clear();

        // Vérifie que l'album a bien été créé dans la base de données
        /** @var Album|null $created */
        $created = $em->getRepository(Album::class)->findOneBy(['name' => $albumName]);

        try {
            // Vérifie que l'album a été créé
            self::assertNotNull($created);
            self::assertSame($albumName, $created->getName());
        } finally {
            // Nettoie la base de données en supprimant l'album créé pour ne pas laisser de traces après le test
            if ($created instanceof Album) {
                $managed = $em->contains($created)
                    ? $created
                    : $em->getRepository(Album::class)->find($created->getId());

                if ($managed instanceof Album) {
                    $em->remove($managed);
                    $em->flush();
                }
            }
        }
    }

    /**
     * Teste que la mise à jour d'un album modifie bien le nom et restaure l'original après le test.
     */
    public function testUpdateAlbumUpdatesNameAndRestoresOriginal(): void
    {
        // Crée un client et se connecte en tant qu'administrateur
        $client = static::createClient();
        $this->loginAsAdmin($client);

        // Récupère le dernier album de la base de données pour effectuer le test de mise à jour
        $album = $this->findLastAlbum();
        self::assertNotNull($album);

        // Stocke l'ID et le nom original de l'album pour pouvoir restaurer l'état initial après le test
        $albumId = $album->getId();
        $originalName = $album->getName();
        $updatedName = 'Album Modifié '.bin2hex(random_bytes(3));

        // Accède à la page de mise à jour de l'album et soumet le formulaire avec un nouveau nom
        $crawler = $client->request('GET', '/admin/album/update/'.$albumId);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Remplit et soumet le formulaire de mise à jour de l'album avec le nouveau nom
        $form = $crawler->filter('form')->first()->form([
            'album[name]' => $updatedName,
        ]);
        $client->submit($form);

        // Vérifie que la réponse est une redirection vers la liste des albums et suit la redirection
        self::assertResponseRedirects('/admin/album');
        $client->followRedirect();

        // Vérifie que la réponse finale est OK
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Récupère l'EntityManager pour vérifier que le nom de l'album a été mis à jour dans la base de données
        $em = $this->getEntityManager();
        $em->clear();

        try {
            // Vérifie que le nom de l'album a bien été mis à jour dans la base de données
            /** @var Album|null $reloaded */
            $reloaded = $em->getRepository(Album::class)->find($albumId);
            self::assertNotNull($reloaded);
            self::assertSame($updatedName, $reloaded->getName());
        } finally {
            // Restaure le nom original de l'album pour ne pas laisser de traces après le test
            $em->clear();
            /** @var Album|null $toRestore */
            $toRestore = $em->getRepository(Album::class)->find($albumId);
            if ($toRestore instanceof Album) {
                $toRestore->setName($originalName);
                $em->flush();
            }
        }
    }

    /**
     * Teste que la suppression d'un album avec un jeton CSRF invalide est refusée.
     */
    public function testDeleteAlbumRejectsInvalidCsrfToken(): void
    {
        // Crée un client et se connecte en tant qu'administrateur
        $client = static::createClient();
        $this->loginAsAdmin($client);

        // Récupère le dernier album de la base de données pour effectuer le test de suppression
        $album = $this->findLastAlbum();
        self::assertNotNull($album);

        // Effectue la requête de suppression avec un jeton CSRF invalide
        $client->request('POST', '/admin/album/delete/'.$album->getId(), [
            '_token' => 'jeton_csrf_invalide',
        ]);

        // Vérifie que la réponse est un code HTTP 403 Forbidden,
        // indiquant que l'accès est refusé en raison du jeton CSRF invalide
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    /**
     * Teste que la suppression d'un album avec un jeton CSRF valide supprime bien l'entité.
     */
    public function testDeleteAlbumRemovesEntityWithValidCsrfToken(): void
    {
        // Crée un client et se connecte en tant qu'administrateur
        $client = static::createClient();
        $this->loginAsAdmin($client);

        // Crée un album dédié pour ne pas consommer les albums des fixtures
        $crawler = $client->request('GET', '/admin/album/add');
        $albumName = 'À supprimer '.bin2hex(random_bytes(4));
        $form = $crawler->filter('form')->first()->form([
            'album[name]' => $albumName,
        ]);
        $client->submit($form);
        $client->followRedirect();

        // Récupère l'EntityManager pour vérifier que l'album a été créé dans la base de données
        $em = $this->getEntityManager();
        $em->clear();

        // Récupère l'album créé pour obtenir son ID et le supprimer ensuite
        /** @var Album|null $album */
        $album = $em->getRepository(Album::class)->findOneBy(['name' => $albumName]);
        self::assertNotNull($album);
        $albumId = $album->getId();

        // Récupère le jeton CSRF depuis la page d'index des albums pour effectuer la suppression
        $indexCrawler = $client->request('GET', '/admin/album');
        $token = $indexCrawler->filter(
            'form[action="/admin/album/delete/'.$albumId.'"] input[name="_token"]'
        )->attr('value');
        self::assertNotNull($token);

        // Effectue la requête de suppression avec le jeton CSRF valide
        $client->request('POST', '/admin/album/delete/'.$albumId, [
            '_token' => $token,
        ]);

        // Vérifie que la réponse est une redirection vers la liste des albums et suit la redirection
        self::assertResponseRedirects('/admin/album');
        $client->followRedirect();
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Vérifie que l'album a été supprimé de la base de données
        $em->clear();
        self::assertNull($em->getRepository(Album::class)->find($albumId));
    }

    /**
     * Connecte le client en tant qu'administrateur.
     *
     * @param KernelBrowser $client Le client à connecter
     *
     * @return User|null L'utilisateur administrateur connecté ou null si non trouvé
     */
    private function loginAsAdmin(KernelBrowser $client): ?User
    {
        // Récupère l'EntityManager pour accéder à la base de données
        $em = $this->getEntityManager();

        // Récupère l'utilisateur administrateur
        /** @var User|null $admin */
        $admin = $em->getRepository(User::class)->findOneBy(['email' => self::ADMIN_EMAIL]);
        if (!$admin instanceof User) {
            return null;
        }

        // Connecte le client en tant qu'utilisateur administrateur
        $client->loginUser($admin);

        return $admin;
    }

    /**
     * Récupère le premier invité de la liste.
     *
     * @return User|null Le premier invité ou null s'il n'y a pas d'invités
     */
    private function findFirstGuest(): ?User
    {
        // Récupère l'EntityManager pour accéder à la base de données
        $em = $this->getEntityManager();
        $summaries = $em->getRepository(User::class)->findGuestSummaries(1, 0, false);

        if ([] === $summaries) {
            return null;
        }

        // Retourne le premier invité trouvé ou null s'il n'y a pas d'invités
        return $em->getRepository(User::class)->find($summaries[0]->getId());
    }

    /**
     * Récupère le dernier album de la liste.
     *
     * @return Album|null Le dernier album ou null s'il n'y a pas d'albums
     */
    private function findLastAlbum(): ?Album
    {
        // Récupère l'EntityManager pour accéder à la base de données
        $em = $this->getEntityManager();

        // Récupère les albums triés par ID décroissant et limite le résultat à 1 pour obtenir le dernier album
        /** @var list<Album> $albums */
        $albums = $em->getRepository(Album::class)->findBy([], ['id' => 'DESC'], 1);

        // Retourne le dernier album trouvé ou null s'il n'y a pas d'albums
        return $albums[0] ?? null;
    }

    /**
     * Récupère l'EntityManager.
     *
     * @return EntityManagerInterface L'EntityManager
     */
    private function getEntityManager(): EntityManagerInterface
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        return $em;
    }
}
