<?php

// namespace App\Tests\Unit\Controller;

namespace App\Tests\Unit\Front\Controller;

use App\Controller\HomeController;
use App\Dto\GuestSummary;
use App\Entity\Album;
use App\Entity\Media;
use App\Entity\User;
use App\Repository\AlbumRepository;
use App\Repository\MediaRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Environment;

final class HomeControllerTest extends TestCase
{
    private EntityManagerInterface&MockObject $em;
    private UserRepository&MockObject $userRepository;
    private AlbumRepository&MockObject $albumRepository;
    private MediaRepository&MockObject $mediaRepository;
    private Environment&MockObject $twig;
    private HomeController $controller;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->userRepository = $this->createMock(UserRepository::class);
        $this->albumRepository = $this->createMock(AlbumRepository::class);
        $this->mediaRepository = $this->createMock(MediaRepository::class);
        $this->twig = $this->createMock(Environment::class);

        $this->em->method('getRepository')
            ->willReturnMap([
                [User::class, $this->userRepository],
                [Album::class, $this->albumRepository],
                [Media::class, $this->mediaRepository],
            ]);

        $container = new Container();
        $container->set('twig', $this->twig);

        $this->controller = new HomeController($this->em, $this->userRepository, $this->mediaRepository);
        $this->controller->setContainer($container);
    }

    /**
     * Teste que la méthode home() rend correctement la vue de la page d'accueil.
     */
    public function testHomeRendersView(): void
    {
        $this->twig
            ->expects($this->once())
            ->method('render')
            ->with('front/home.html.twig', [])
            ->willReturn('<html>home</html>');

        $response = $this->controller->home();

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame('<html>home</html>', $response->getContent());
    }

    /**
     * Teste que la méthode about() rend correctement la vue de la page "À propos".
     */
    public function testAboutRendersView(): void
    {
        $this->twig
            ->expects($this->once())
            ->method('render')
            ->with('front/about.html.twig', [])
            ->willReturn('<html>about</html>');

        $response = $this->controller->about();

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame('<html>about</html>', $response->getContent());
    }

    /**
     * Teste que la méthode guests() rend correctement la vue avec les invités non révoqués.
     */
    public function testGuestsRendersNonRevokedGuests(): void
    {
        // Crée un tableau d'invités fictifs
        $guests = [new GuestSummary(1, 'Guest', 2)];

        // Configure le repository pour retourner ces invités fictifs
        $this->userRepository
            ->expects($this->once())
            ->method('findGuestSummaries')
            ->with(null, 0, true)
            ->willReturn($guests);

        // Configure le moteur de rendu Twig pour s'attendre à un rendu avec les invités
        $this->twig
            ->expects($this->once())
            ->method('render')
            ->with('front/guests.html.twig', ['guests' => $guests])
            ->willReturn('<html>guests</html>');

        // Appelle la méthode guests() et vérifie que le contenu de la réponse est celui attendu
        $response = $this->controller->guests();

        // Vérifie que le contenu de la réponse est celui attendu
        $this->assertSame('<html>guests</html>', $response->getContent());
    }

    /**
     * Teste que la méthode guest() lance une exception NotFoundHttpException lorsque l'invité est introuvable.
     */
    public function testGuestThrowsNotFoundWhenMissing(): void
    {
        $this->userRepository
            ->expects($this->once())
            ->method('find')
            ->with(99)
            ->willReturn(null);

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Invité introuvable.');

        $this->controller->guest(99);
    }

    /**
     * Teste que la méthode guest() lance une exception NotFoundHttpException lorsque l'invité est révoqué ou un administrateur.
     *
     * @param bool $isRevoked Indique si l'invité est révoqué
     * @param bool $isAdmin   Indique si l'invité est un administrateur
     */
    #[DataProvider('invalidGuestFlagsProvider')]
    public function testGuestThrowsNotFoundWhenRevokedOrAdmin(bool $isRevoked, bool $isAdmin): void
    {
        // Crée un utilisateur fictif avec les drapeaux spécifiés
        $user = $this->createMock(User::class);
        $user->method('isRevoked')->willReturn($isRevoked);
        $user->method('isAdmin')->willReturn($isAdmin);

        // Configure le repository pour retourner cet utilisateur fictif
        $this->userRepository
            ->expects($this->once())    // S'attend à ce que la méthode find() soit appelée une seule fois
            ->method('find')
            ->with(5)                   // L'identifiant de l'invité à tester
            ->willReturn($user);        // Retourne l'utilisateur fictif créé ci-dessus

        // S'attend à ce que la méthode guest() lance une exception NotFoundHttpException
        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Invité introuvable.');

        // Appelle la méthode guest() avec l'identifiant de l'invité
        $this->controller->guest(5);
    }

    /**
     * @return array<string, array{bool, bool}>
     */
    public static function invalidGuestFlagsProvider(): array
    {
        return [
            'revoked user' => [true, false],
            'admin user' => [false, true],
            'revoked admin user' => [true, true],
        ];
    }

    /**
     * Teste que la méthode guest() rend correctement la vue avec un invité valide.
     */
    public function testGuestRendersValidGuest(): void
    {
        $guest = $this->createMock(User::class);
        $guest->method('isRevoked')->willReturn(false);
        $guest->method('isAdmin')->willReturn(false);

        $this->userRepository
            ->expects($this->once())
            ->method('find')
            ->with(12)
            ->willReturn($guest);

        $this->twig
            ->expects($this->once())
            ->method('render')
            ->with('front/guest.html.twig', ['guest' => $guest])
            ->willReturn('<html>guest</html>');

        $response = $this->controller->guest(12);

        $this->assertSame('<html>guest</html>', $response->getContent());
    }

    /**
     * Teste que la méthode portfolio() rend correctement la vue avec les albums et les médias de l'administrateur.
     */
    public function testPortfolioWithoutIdLoadsAdminMedias(): void
    {
        $albums = [$this->createMock(Album::class)];
        $medias = [$this->createMock(Media::class)];

        $this->albumRepository->expects($this->once())->method('findAll')->willReturn($albums);
        $this->mediaRepository
            ->expects($this->once())
            ->method('findByAdmin')
            ->willReturn($medias);
        $this->mediaRepository->expects($this->never())->method('findByAlbum');

        $this->twig
            ->expects($this->once())
            ->method('render')
            ->with('front/portfolio.html.twig', [
                'albums' => $albums,
                'album' => null,
                'medias' => $medias,
            ])
            ->willReturn('<html>portfolio</html>');

        $response = $this->controller->portfolio();

        $this->assertSame('<html>portfolio</html>', $response->getContent());
    }

    /**
     * Teste que la méthode portfolio() rend correctement la vue avec les médias d'un album spécifique.
     */
    public function testPortfolioWithAlbumIdLoadsAlbumMedias(): void
    {
        // Crée un album fictif avec l'identifiant 3
        $album = $this->createMock(Album::class);
        $album->method('getId')->willReturn(3);
        $albums = [$album];

        // Crée un média fictif associé à l'album
        $medias = [$this->createMock(Media::class)];

        // Configure le repository pour retourner les albums et les médias
        $this->albumRepository->expects($this->once())->method('findAll')->willReturn($albums);

        // Configure le repository pour retourner l'album spécifique
        $this->mediaRepository
            ->expects($this->once())
            ->method('findByAlbum')
            ->with($album)
            ->willReturn($medias);

        // S'assure que la méthode findByUser() n'est jamais appelée
        $this->mediaRepository->expects($this->never())->method('findByUser');

        // Configure le moteur de rendu Twig pour s'attendre à un rendu avec les albums, l'album spécifique et les médias
        $this->twig
            ->expects($this->once())
            ->method('render')
            ->with('front/portfolio.html.twig', [
                'albums' => $albums,
                'album' => $album,
                'medias' => $medias,
            ])
            ->willReturn('<html>portfolio-album</html>');

        // Appelle la méthode portfolio() avec l'identifiant de l'album
        $response = $this->controller->portfolio(3);

        // Vérifie que le contenu de la réponse est celui attendu
        $this->assertSame('<html>portfolio-album</html>', $response->getContent());
    }
}
