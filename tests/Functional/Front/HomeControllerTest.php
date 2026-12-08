<?php

namespace App\Tests\Functional\Front;

use App\Entity\Album;
use App\Entity\Media;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Classe de test fonctionnel pour le contrôleur HomeController.
 * Cette classe teste les fonctionnalités liées à la page d'accueil et aux pages des invités et du portfolio.
 */
final class HomeControllerTest extends WebTestCase
{
    /**
     * Teste que la page d'accueil est accessible et retourne un code de statut HTTP 200.
     */
    public function testHomePageIsAccessible(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSelectorTextContains('h2', 'Photographe');
    }

    /**
     * Teste que la page des invités affiche uniquement les invités non révoqués et non Admin.
     */
    public function testGuestsPageListsOnlyNonRevokedGuests(): void
    {
        $client = static::createClient();
        $em = $this->getEntityManager();

        /** @var list<User> $activeGuests */
        // Récupère tous les invités actifs (non révoqués) depuis la base de données
        $activeGuests = $em->getRepository(User::class)->findGuests(null, 0, true);

        // Récupère un invité révoqué et un administrateur u'il n'est pas affiché sur la page des invités
        $revokedGuest = $em->getRepository(User::class)->findOneBy(['isRevoked' => true]);

        // Récupère un administrateur pour vérifier qu'il n'est pas affiché sur la page des invités
        $admin = $this->findAdminUser($em);

        // Vérifie que les invités actifs sont bien présents et que l'invité révoqué et l'administrateur ne sont pas présents
        self::assertCount(2, $activeGuests);
        self::assertNotNull($revokedGuest);
        self::assertNotNull($admin);

        $crawler = $client->request('GET', '/guests');

        // Vérifie que la réponse HTTP est correcte et que le nombre d'invités affichés correspond au nombre d'invités actifs
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertCount(2, $crawler->filter('.guest'));

        // Récupère le contenu de la réponse pour vérifier la présence des invités actifs et l'absence de l'invité révoqué et de l'administrateur
        $content = (string) $client->getResponse()->getContent();

        foreach ($activeGuests as $guest) {
            self::assertStringContainsString((string) $guest->getName(), $content);
            self::assertStringContainsString('/guest/'.$guest->getId(), $content);
        }

        // Vérifie que l'invité révoqué et l'administrateur ne sont pas présents dans le contenu de la page
        self::assertStringNotContainsString((string) $revokedGuest->getName(), $content);
        self::assertStringNotContainsString('/guest/'.$revokedGuest->getId(), $content);
        self::assertStringNotContainsString((string) $admin->getName(), $content);
    }

    /**
     * Teste que la page de détails d'un invité affiche correctement les informations de l'invité actif.
     */
    public function testGuestDetailPageRendersForActiveGuest(): void
    {
        $client = static::createClient();
        $em = $this->getEntityManager();

        // Récupère un invité actif (non révoqué et non Administrateur) depuis la base de données
        /** @var list<User> $activeGuests */
        $activeGuests = $em->getRepository(User::class)->findGuests(1, 0, true);
        self::assertNotEmpty($activeGuests);
        $activeGuest = $activeGuests[0];

        // Effectue une requête GET vers la page de détails de l'invité actif
        $client->request('GET', '/guest/'.$activeGuest->getId());

        // Vérifie que la réponse HTTP est correcte
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Récupère le contenu de la réponse pour vérifier la présence des informations de l'invité actif
        $content = (string) $client->getResponse()->getContent();

        // Vérifie que le nom de l'invité actif sont présents dans le contenu de la page
        self::assertStringContainsString((string) $activeGuest->getName(), $content);
    }

    /**
     * Teste que la page de détails d'un invité retourne une erreur 404 pour un invité révoqué.
     */
    public function testGuestDetailPageReturnsNotFoundForRevokedGuest(): void
    {
        $client = static::createClient();
        $em = $this->getEntityManager();

        // Récupère un invité révoqué depuis la base de données
        $revokedGuest = $em->getRepository(User::class)->findOneBy(['isRevoked' => true]);
        self::assertNotNull($revokedGuest);

        $client->request('GET', '/guest/'.$revokedGuest->getId());

        // Vérifie que la réponse HTTP est une erreur 404 (Not Found) pour l'invité révoqué
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    /**
     * Teste que la page de détails d'un invité retourne une erreur 404 pour un invité qui est un administrateur.
     */
    public function testGuestDetailPageReturnsNotFoundForAdmin(): void
    {
        $client = static::createClient();
        $em = $this->getEntityManager();

        // Récupère un administrateur depuis la base de données
        $admin = $this->findAdminUser($em);
        self::assertNotNull($admin);

        $client->request('GET', '/guest/'.$admin->getId());

        // Vérifie que la réponse HTTP est une erreur 404 (Not Found) pour l'administrateur
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    /**
     * Teste que la page de détails d'un invité retourne une erreur 404 pour un invité inexistant.
     */
    public function testGuestDetailPageReturnsNotFoundWhenMissing(): void
    {
        $client = static::createClient();
        $client->request('GET', '/guest/999999');

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    /**
     * Teste que la page de portfolio sans ID affiche les médias de l'administrateur.
     */
    public function testPortfolioWithoutIdDisplaysAdminMedias(): void
    {
        $client = static::createClient();
        $em = $this->getEntityManager();

        // Récupère l'administrateur pour vérifier qu'il possède des médias
        $admin = $this->findAdminUser($em);
        self::assertNotNull($admin);

        // Récupère les médias de l'administrateur pour vérifier qu'ils sont affichés sur la page de portfolio
        $adminMedias = $em->getRepository(Media::class)->findBy(['user' => $admin]);
        self::assertCount(50, $adminMedias);

        $client->request('GET', '/portfolio');

        // Vérifie que la réponse HTTP est correcte
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Récupère le contenu de la réponse pour vérifier la présence des médias de l'administrateur
        $content = (string) $client->getResponse()->getContent();

        // Vérifie que le titre du premier média de l'administrateur est présent dans le contenu de la page
        $firstMedia = $adminMedias[0];
        self::assertStringContainsString($firstMedia->getTitle(), $content);
    }

    /**
     * Teste que la page de portfolio avec un ID d'album affiche les médias de l'album correspondant.
     */
    public function testPortfolioWithAlbumIdDisplaysTenAlbumMedias(): void
    {
        $client = static::createClient();
        $em = $this->getEntityManager();

        // Récupère un album pour vérifier qu'il possède des médias
        $album = $em->getRepository(Album::class)->findOneBy([]);
        self::assertNotNull($album);

        // Récupère les médias de l'album pour vérifier qu'ils sont affichés sur la page de portfolio
        $albumMedias = $em->getRepository(Media::class)->findBy(['album' => $album]);
        self::assertCount(10, $albumMedias);

        $client->request('GET', '/portfolio/'.$album->getId());

        // Vérifie que la réponse HTTP est correcte
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        // Récupère le contenu de la réponse pour vérifier la présence des médias de l'album
        $content = (string) $client->getResponse()->getContent();

        // Vérifie que le titre du premier média de l'album est présent dans le contenu de la page
        self::assertStringContainsString($albumMedias[0]->getTitle(), $content);
    }

    /**
     * Teste que la page de portfolio avec un ID d'album inexistant retourne une erreur 404.
     */
    public function testPortfolioWithUnknownAlbumIdReturnsNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/portfolio/999999');

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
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

    /**
     * Trouve un utilisateur qui est un administrateur.
     *
     * @param EntityManagerInterface $em L'EntityManager pour interagir avec la base de données
     *
     * @return User|null L'utilisateur administrateur trouvé, ou null s'il n'existe pas
     */
    private function findAdminUser(EntityManagerInterface $em): ?User
    {
        /** @var list<User> $users */
        $users = $em->getRepository(User::class)->findAll();

        foreach ($users as $user) {
            if ($user->isAdmin()) {
                return $user;
            }
        }

        return null;
    }
}
