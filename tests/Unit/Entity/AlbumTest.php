<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Album;
use PHPUnit\Framework\TestCase;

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
