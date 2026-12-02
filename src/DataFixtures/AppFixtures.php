<?php

namespace App\DataFixtures;

use App\Entity\Album;
use App\Entity\Media;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // 1) Copier toutes les images de /tests/Fixtures/images/ vers /public/uploads/test/
        $sourceDir = $this->projectDir.'/tests/Fixtures/images';
        $targetDir = $this->projectDir.'/public/uploads/test';

        $this->filesystem->remove($targetDir);
        $this->filesystem->mkdir($targetDir);

        $fallbackImage = null;
        if ($this->filesystem->exists($sourceDir)) {
            $finder = new Finder();
            $finder->files()->in($sourceDir)->sortByName();

            foreach ($finder as $file) {
                $destination = $targetDir.'/'.$file->getFilename();
                $this->filesystem->copy($file->getPathname(), $destination, true);

                if (null === $fallbackImage) {
                    $fallbackImage = $destination;
                }
            }
        }

        // 2, 3, 4) Création des utilisateurs
        $admin = $this->createUser(
            name: 'Paul Martin',
            email: 'admin@test.com',
            description: 'Administrateur du site ',
            roles: ['ROLE_ADMIN'],
            plainPassword: 'password',
            isRevoked: false,
        );
        $manager->persist($admin);

        $invite1 = $this->createUser(
            name: 'Ursula Durand',
            email: 'invite1@test.com',
            description: 'Première invitée du site',
            roles: ['ROLE_USER'],
            plainPassword: 'password',
            isRevoked: false,
        );
        $manager->persist($invite1);

        $invite2 = $this->createUser(
            name: 'Paula Cortani',
            email: 'invite2@test.com',
            description: 'Deuxième invitée du site',
            roles: ['ROLE_USER'],
            plainPassword: 'password',
            isRevoked: false,
        );
        $manager->persist($invite2);

        $invite3 = $this->createUser(
            name: 'Julien Frizot',
            email: 'invite3@test.com',
            description: 'Troisième invitée du site',
            roles: ['ROLE_USER'],
            plainPassword: 'password',
            isRevoked: true,
        );
        $manager->persist($invite3);

        // 5) Création des 5 albums
        $albums = [];
        for ($i = 1; $i <= 5; ++$i) {
            $album = new Album();
            $album->setName(\sprintf('Album %d', $i));
            $manager->persist($album);
            $albums[$i] = $album;
        }

        // 6) 50 médias pour admin@test.com (1 à 50, 10 par album : 1..5)
        for ($i = 1; $i <= 50; ++$i) {
            $albumIndex = (int) ceil($i / 10); // 1..10 => 1, 11..20 => 2, ..., 41..50 => 5
            $media = $this->createMedia(
                index: $i,
                user: $admin,
                album: $albums[$albumIndex],
                targetDir: $targetDir,
                fallbackImage: $fallbackImage,
            );
            $manager->persist($media);
        }

        // 7) 50 médias pour invite1@test.com (51 à 100, aucun album)
        for ($i = 51; $i <= 100; ++$i) {
            $media = $this->createMedia(
                index: $i,
                user: $invite1,
                album: null,
                targetDir: $targetDir,
                fallbackImage: $fallbackImage,
            );
            $manager->persist($media);
        }

        // 8) 50 médias pour invite2@test.com (101 à 150, aucun album)
        for ($i = 101; $i <= 150; ++$i) {
            $media = $this->createMedia(
                index: $i,
                user: $invite2,
                album: null,
                targetDir: $targetDir,
                fallbackImage: $fallbackImage,
            );
            $manager->persist($media);
        }

        // 9) 50 médias pour invite3@test.com (151 à 200, aucun album)
        for ($i = 151; $i <= 200; ++$i) {
            $media = $this->createMedia(
                index: $i,
                user: $invite3,
                album: null,
                targetDir: $targetDir,
                fallbackImage: $fallbackImage,
            );
            $manager->persist($media);
        }
        $manager->flush();
    }

    /**
     * @param list<string> $roles
     */
    private function createUser(
        string $name,
        string $email,
        string $description,
        array $roles,
        string $plainPassword,
        bool $isRevoked,
    ): User {
        $user = new User();
        $user->setName($name);
        $user->setEmail($email);
        $user->setDescription($description);
        $user->setRoles($roles);
        $user->setIsRevoked($isRevoked);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        return $user;
    }

    private function createMedia(
        int $index,
        User $user,
        ?Album $album,
        string $targetDir,
        ?string $fallbackImage,
    ): Media {
        $filename = \sprintf('%04d.jpg', $index);
        $relativePath = '/uploads/test/'.$filename;
        $physicalPath = $targetDir.'/'.$filename;

        if (!$this->filesystem->exists($physicalPath) && null !== $fallbackImage && $this->filesystem->exists($fallbackImage)) {
            $this->filesystem->copy($fallbackImage, $physicalPath, true);
        }

        $media = new Media();
        $media->setUser($user);
        $media->setAlbum($album);
        $media->setPath($relativePath);
        $media->setTitle(\sprintf('Titre %d', $index));

        return $media;
    }
}
