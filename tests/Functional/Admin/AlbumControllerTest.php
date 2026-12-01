<?php

namespace App\Tests\Functional\Admin;

use App\Entity\Album;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class AlbumControllerTest extends WebTestCase
{
    private const ADMIN_EMAIL = 'admin@test.com';

    /**
     * Teste que l'accès à la page d'index des albums nécessite une authentification.
     */
    public function testIndexAlbumRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin/album');

        self::assertResponseRedirects('/login');
    }

    /**
     * Teste que l'accès à la page d'index des albums est refusé aux utilisateurs non administrateurs.
     */
    public function testIndexDeniesAccessToNonAdminUser(): void
    {
        $client = static::createClient();
        $guest = $this->findFirstGuest();
        self::assertNotNull($guest);

        $client->loginUser($guest);
        $client->request('GET', '/admin/album');

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    /**
     * Teste que l'accès à la page d'index des albums est autorisé aux administrateurs.
     */
    public function testIndexDisplaysAlbumsForAdmin(): void
    {
        $client = static::createClient();
        $this->loginAsAdmin($client);

        $client->request('GET', '/admin/album');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
    }

    /**
     * Teste que l'ajout d'un album crée bien l'entité et redirige avec un message flash.
     */
    public function testAddAlbumCreatesEntityAndRedirectsWithFlash(): void
    {
        $client = static::createClient();
        $this->loginAsAdmin($client);

        $crawler = $client->request('GET', '/admin/album/add');
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $albumName = 'Album Test '.bin2hex(random_bytes(4));
        $form = $crawler->filter('form')->first()->form([
            'album[name]' => $albumName,
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/admin/album');
        $client->followRedirect();
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $em = $this->getEntityManager();
        $em->clear();
        /** @var Album|null $created */
        $created = $em->getRepository(Album::class)->findOneBy(['name' => $albumName]);

        try {
            self::assertNotNull($created);
            self::assertSame($albumName, $created->getName());
        } finally {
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
        $client = static::createClient();
        $this->loginAsAdmin($client);

        $album = $this->findLastAlbum();
        self::assertNotNull($album);

        $albumId = $album->getId();
        $originalName = $album->getName();
        $updatedName = 'Album Modifié '.bin2hex(random_bytes(3));

        $crawler = $client->request('GET', '/admin/album/update/'.$albumId);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $form = $crawler->filter('form')->first()->form([
            'album[name]' => $updatedName,
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/admin/album');
        $client->followRedirect();
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $em = $this->getEntityManager();
        $em->clear();

        try {
            /** @var Album|null $reloaded */
            $reloaded = $em->getRepository(Album::class)->find($albumId);
            self::assertNotNull($reloaded);
            self::assertSame($updatedName, $reloaded->getName());
        } finally {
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
        $client = static::createClient();
        $this->loginAsAdmin($client);

        $album = $this->findLastAlbum();
        self::assertNotNull($album);

        $client->request('POST', '/admin/album/delete/'.$album->getId(), [
            '_token' => 'jeton_csrf_invalide',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    /**
     * Teste que la suppression d'un album avec un jeton CSRF valide supprime bien l'entité.
     */
    public function testDeleteAlbumRemovesEntityWithValidCsrfToken(): void
    {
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

        $em = $this->getEntityManager();
        $em->clear();
        /** @var Album|null $album */
        $album = $em->getRepository(Album::class)->findOneBy(['name' => $albumName]);
        self::assertNotNull($album);
        $albumId = $album->getId();

        $indexCrawler = $client->request('GET', '/admin/album');
        $token = $indexCrawler->filter(
            'form[action="/admin/album/delete/'.$albumId.'"] input[name="_token"]'
        )->attr('value');
        self::assertNotNull($token);

        $client->request('POST', '/admin/album/delete/'.$albumId, [
            '_token' => $token,
        ]);

        self::assertResponseRedirects('/admin/album');
        $client->followRedirect();
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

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
        $em = $this->getEntityManager();
        /** @var User|null $admin */
        $admin = $em->getRepository(User::class)->findOneBy(['email' => self::ADMIN_EMAIL]);
        if (!$admin instanceof User) {
            return null;
        }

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
        $em = $this->getEntityManager();
        /** @var list<User> $guests */
        $guests = $em->getRepository(User::class)->findGuests(1, 0, false);

        return $guests[0] ?? null;
    }

    /**
     * Récupère le dernier album de la liste.
     *
     * @return Album|null Le dernier album ou null s'il n'y a pas d'albums
     */
    private function findLastAlbum(): ?Album
    {
        $em = $this->getEntityManager();
        /** @var list<Album> $albums */
        $albums = $em->getRepository(Album::class)->findBy([], ['id' => 'DESC'], 1);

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
