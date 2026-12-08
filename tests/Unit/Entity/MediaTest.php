<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Album;
use App\Entity\Media;
use App\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Classe de test unitaire pour l'entité Media.
 * Cette classe teste les fonctionnalités de base de l'entité Media, telles que les relations avec User et Album, ainsi que les getters et setters.
 */
final class MediaTest extends TestCase
{
    /**
     * Teste que les relations user et album sont nulles par défaut et que la propriété file est également nulle.
     */
    public function testInitialStateHasNullRelationsAndFile(): void
    {
        $media = new Media();

        self::assertNull($media->getId());
        self::assertNull($media->getUser());
        self::assertNull($media->getAlbum());
        self::assertNull($media->getFile());
    }

    /**
     * Teste les getters et setters pour les relations user et album.
     */
    public function testUserGetterAndSetter(): void
    {
        $media = new Media();
        $user = new User();

        $media->setUser($user);
        self::assertSame($user, $media->getUser());

        $media->setUser(null);
        self::assertNull($media->getUser());
    }

    /**
     * Teste les getters et setters pour la relation album.
     */
    public function testAlbumGetterAndSetter(): void
    {
        $media = new Media();
        $album = new Album();

        $media->setAlbum($album);
        self::assertSame($album, $media->getAlbum());

        $media->setAlbum(null);
        self::assertNull($media->getAlbum());
    }

    /**
     * Teste les getters et setters pour les propriétés path et title.
     */
    public function testPathAndTitleGettersAndSetters(): void
    {
        $media = new Media();

        $media->setPath('/uploads/test/0001.jpg');
        $media->setTitle('Photo 0001');

        self::assertSame('/uploads/test/0001.jpg', $media->getPath());
        self::assertSame('Photo 0001', $media->getTitle());
    }

    /**
     * Teste les getters et setters pour la propriété file.
     */
    public function testFileGetterAndSetter(): void
    {
        $media = new Media();
        $uploadedFile = $this->createStub(UploadedFile::class);

        $media->setFile($uploadedFile);
        self::assertSame($uploadedFile, $media->getFile());

        $media->setFile(null);
        self::assertNull($media->getFile());
    }
}
