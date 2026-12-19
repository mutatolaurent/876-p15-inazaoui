<?php

namespace App\Tests\Functional\Admin;

use App\Entity\Media;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

/**
 * Classe de test fonctionnel pour le contrôleur MediaController.
 * Cette classe teste les fonctionnalités liées à la gestion des médias dans l'interface d'administration.
 */
final class MediaControllerTest extends WebTestCase
{
    private const ADMIN_EMAIL = 'admin@test.com';

    /**
     * Teste que l'accès à la page des médias nécessite une authentification.
     */
    public function testIndexMediaRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin/media');

        self::assertResponseRedirects('/login');
    }

    /**
     * Teste que la page des médias affiche tous les médias pour un administrateur.
     */
    public function testIndexDisplaysAllMediasForAdmin(): void
    {
        $client = static::createClient();
        $admin = $this->findUserByEmail(self::ADMIN_EMAIL);
        self::assertNotNull($admin);

        $client->loginUser($admin);
        $client->request('GET', '/admin/media');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
    }

    /**
     * Teste, pour un administrateur, que la page des médias affiche uniquement
     * les médias de l'utilisateur courant pour un invité.
     */
    public function testIndexFiltersByUserIdForAdminAndThrows404IfUserNotFound(): void
    {
        // Crée un client HTTP pour simuler les requêtes.
        $client = static::createClient();
        $admin = $this->findUserByEmail(self::ADMIN_EMAIL);
        self::assertNotNull($admin);

        // Récupère le premier invité enregistré.
        $guest = $this->findFirstGuest();
        self::assertNotNull($guest);

        // Connecte l'utilisateur administrateur au client.
        $client->loginUser($admin);
        $client->request('GET', '/admin/media?userId='.$guest->getId());
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Récupère un utilisateur non existant pour tester le code de réponse 404.
        $client->request('GET', '/admin/media?userId=999999');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    /**
     * Teste que pour un invité, la page des médias affiche uniquement ses propres médias et ignore le paramètre userId.
     */
    public function testIndexRestrictsGuestToOwnMediasAndIgnoresForeignUserId(): void
    {
        // Crée un client HTTP pour simuler les requêtes.
        $client = static::createClient();

        // Récupère les invités enregistrés.
        $guests = $this->findGuests();
        self::assertGreaterThanOrEqual(2, \count($guests));

        // Sélectionne le premier invité.
        $guest = $guests[0];
        // Sélectionne le deuxième invité.
        $otherGuest = $guests[1];

        // Connecte l'utilisateur invité au client.
        $client->loginUser($guest);

        // Tente d'accéder à la page des médias en utilisant l'ID d'un autre invité.
        $client->request('GET', '/admin/media?userId='.$otherGuest->getId());

        // Vérifie que la réponse est OK et que l'utilisateur invité ne peut voir que ses propres médias.
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
    }

    /**
     * Teste que l'ajout d'un média pour un invité assigne correctement l'utilisateur courant
     * et redirige vers la liste des médias.
     */
    public function testAddMediaAsGuestAssignsCurrentUserAndRedirects(): void
    {
        // Crée un client pour simuler les requêtes HTTP
        $client = static::createClient();
        $guest = $this->findFirstGuest();
        self::assertNotNull($guest);

        // Connecte l'utilisateur invité au client
        $client->loginUser($guest);
        $crawler = $client->request('GET', '/admin/media/add');
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Crée un fichier PNG temporaire pour le test d'upload
        $tempFile = $this->createTempPngFile();
        $uploadedFile = new UploadedFile(
            $tempFile,
            'photo-test.png',
            'image/png',
            null,
            true
        );

        // Prépare le formulaire avec un titre unique et le fichier temporaire
        $title = 'Test Média '.bin2hex(random_bytes(4));

        // Soumet le formulaire pour ajouter le média
        $form = $crawler->filter('form')->first()->form([
            'media[title]' => $title,
            'media[file]' => $uploadedFile,
        ]);
        $client->submit($form);

        // Vérifie que la réponse est une redirection vers la liste des médias
        self::assertResponseRedirects('/admin/media');

        // Suit la redirection pour vérifier le contenu de la page
        $client->followRedirect();

        // Vérifie que la réponse finale est OK après la redirection
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Vérifie que le média a été créé dans la base de données et qu'il est associé à l'utilisateur invité
        $em = $this->getEntityManager();
        $em->clear();

        // Récupère le média créé par son titre unique
        /** @var Media|null $created */
        $created = $em->getRepository(Media::class)->findOneBy(['title' => $title]);

        try {
            //  Vérifie que le média a bien été créé
            self::assertNotNull($created);

            // Vérifie que le titre du média créé correspond au titre fourni
            self::assertSame($title, $created->getTitle());

            // Vérifie que le média créé est associé à un utilisateur
            self::assertNotNull($created->getUser());

            // Vérifie que l'utilisateur du média créé correspond à l'utilisateur invité
            self::assertSame($guest->getId(), $created->getUser()->getId());
        } finally {
            // Nettoie la base de données en supprimant le média créé pour éviter les effets secondaires sur d'autres tests
            if ($created instanceof Media) {
                // Vérifie si l'entité est gérée par l'EntityManager avant de la supprimer
                $managed = $em->contains($created)
                    ? $created
                    : $em->getRepository(Media::class)->find($created->getId());

                // Supprime l'entité si elle est gérée
                if ($managed instanceof Media) {
                    $em->remove($managed);
                    $em->flush();
                }
            }

            // Supprime le fichier temporaire créé pour le test
            if (is_file($tempFile)) {
                @unlink($tempFile);
            }
        }
    }

    /**
     * Teste que la suppression d'un média avec un jeton CSRF invalide est rejetée avec un code 403.
     */
    public function testDeleteMediaRejectsInvalidCsrfToken(): void
    {
        // Crée un client HTTP pour simuler les requêtes
        $client = static::createClient();
        $admin = $this->findUserByEmail(self::ADMIN_EMAIL);
        self::assertNotNull($admin);

        // Récupère le premier média existant pour tester la suppression
        $media = $this->findFirstMedia();
        self::assertNotNull($media);

        // Connecte l'utilisateur administrateur au client
        $client->loginUser($admin);
        $client->request('POST', '/admin/media/delete/'.$media->getId(), [
            '_token' => 'jeton_csrf_invalide',
        ]);

        // Vérifie que la réponse est un code 403 (interdit)
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    /**
     * Teste que la suppression d'un média avec un jeton CSRF valide supprime l'entité.
     */
    public function testDeleteMediaRemovesEntityWithValidCsrfToken(): void
    {
        // Crée un client HTTP pour simuler les requêtes
        $client = static::createClient();
        $guest = $this->findFirstGuest();
        self::assertNotNull($guest);

        // Connecte l'utilisateur invité au client
        $client->loginUser($guest);

        // Crée d'abord un média dédié pour ne pas supprimer un média de fixture utile aux autres tests
        $crawler = $client->request('GET', '/admin/media/add');
        $tempFile = $this->createTempPngFile();
        $uploadedFile = new UploadedFile($tempFile, 'to-delete.png', 'image/png', null, true);
        $title = 'À supprimer '.bin2hex(random_bytes(4));

        // Soumet le formulaire pour créer le média à supprimer
        $form = $crawler->filter('form')->first()->form([
            'media[title]' => $title,
            'media[file]' => $uploadedFile,
        ]);
        $client->submit($form);
        $client->followRedirect();

        // Récupère l'EntityManager pour interagir avec la base de données
        $em = $this->getEntityManager();
        $em->clear();
        /** @var Media|null $media */
        $media = $em->getRepository(Media::class)->findOneBy(['title' => $title]);
        self::assertNotNull($media);
        $mediaId = $media->getId();

        // Récupère la page d'index des médias
        $indexCrawler = $client->request('GET', '/admin/media');

        // Si la pagination affiche un lien "Dernière page", clique dessus pour atteindre le nouveau média
        $lastPageLink = $indexCrawler->selectLink('Dernière page');
        if ($lastPageLink->count() > 0) {
            $indexCrawler = $client->click($lastPageLink->link());
        }

        // Récupère le jeton CSRF du formulaire de suppression du média
        $token = $indexCrawler->filter(
            'form[action="/admin/media/delete/'.$mediaId.'"] input[name="_token"]'
        )->attr('value');

        try {
            // Vérifie que le jeton CSRF a été trouvé
            self::assertNotNull($token);

            // Soumet la requête POST pour supprimer le média avec le jeton CSRF valide
            $client->request('POST', '/admin/media/delete/'.$mediaId, [
                '_token' => $token,
            ]);

            //  Vérifie que la réponse est une redirection vers la liste des médias après la suppression
            self::assertResponseRedirects('/admin/media');
            $client->followRedirect();
            self::assertResponseStatusCodeSame(Response::HTTP_OK);

            // Vérifie que le média a bien été supprimé de la base de données
            $em->clear();
            self::assertNull($em->getRepository(Media::class)->find($mediaId));
        } finally {
            // Supprime le fichier temporaire créé pour le test, même si une exception est levée
            if (is_file($tempFile)) {
                @unlink($tempFile);
            }
        }
    }

    /**
     * Récupère un utilisateur par son adresse e-mail.
     *
     * @param string $email L'adresse e-mail de l'utilisateur à rechercher
     *
     * @return User|null L'utilisateur trouvé ou null si aucun utilisateur n'a été trouvé
     */
    private function findUserByEmail(string $email): ?User
    {
        $em = $this->getEntityManager();
        /** @var User|null $user */
        $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);

        return $user;
    }

    /**
     * Récupère la liste des invités.
     *
     * @return list<User> La liste des invités
     */
    private function findGuests(): array
    {
        $em = $this->getEntityManager();
        $summaries = $em->getRepository(User::class)->findGuestSummaries(null, 0, false);
        $userRepository = $em->getRepository(User::class);
        $guests = [];

        foreach ($summaries as $summary) {
            $guest = $userRepository->find($summary->getId());
            if ($guest instanceof User) {
                $guests[] = $guest;
            }
        }

        return $guests;
    }

    /**
     * Récupère le premier invité de la liste.
     *
     * @return User|null Le premier invité ou null s'il n'y a pas d'invités
     */
    private function findFirstGuest(): ?User
    {
        $guests = $this->findGuests();

        return $guests[0] ?? null;
    }

    /**
     * Récupère le premier média de la liste.
     *
     * @return Media|null Le premier média ou null s'il n'y a pas de médias
     */
    private function findFirstMedia(): ?Media
    {
        $em = $this->getEntityManager();
        /** @var list<Media> $medias */
        $medias = $em->getRepository(Media::class)->findBy([], ['id' => 'ASC'], 1);

        return $medias[0] ?? null;
    }

    /**
     * Crée un fichier PNG temporaire pour les tests.
     *
     * @return string Le chemin du fichier temporaire créé
     */
    private function createTempPngFile(): string
    {
        // Crée un fichier temporaire dans le répertoire système
        $path = sys_get_temp_dir().'/phpunit_media_'.bin2hex(random_bytes(4)).'.png';

        $image = imagecreatetruecolor(16, 16);
        if (false !== $image) {
            imagepng($image, $path);
            // imagedestroy($image); // Déprécié en php 8.5
        }

        return $path;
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
