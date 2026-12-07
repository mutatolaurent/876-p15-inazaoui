<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Album;
use PHPUnit\Framework\TestCase;

/**
 * Classe de test unitaire pour l'entité Album.
 * Cette classe teste les fonctionnalités de base de l'entité Album, telles que les getters et setters.
 */
final class AlbumTest extends TestCase
{
    public function testIdIsNullByDefault(): void
    {
        $album = new Album();

        self::assertNull($album->getId());
    }

    public function testNameGetterAndSetter(): void
    {
        $album = new Album();
        $album->setName('Exposition Hiver');

        self::assertSame('Exposition Hiver', $album->getName());
    }
}
