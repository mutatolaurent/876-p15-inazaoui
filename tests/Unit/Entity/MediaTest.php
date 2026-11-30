<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Media;
use PHPUnit\Framework\TestCase;

final class MediaTest extends TestCase
{
    /**
     * Teste que les relations user et album sont nulles par défaut et que la propriété file est également nulle.
     */
    public function testInitialStateHasNullRelationsAndFile(): void
    {
        $media = new Media();

        $this->assertNull($media->getId());
        $this->assertNull($media->getUser());
        $this->assertNull($media->getAlbum());
        $this->assertNull($media->getFile());
    }
}
