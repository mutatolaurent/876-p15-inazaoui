<?php

namespace App\Dto;

/**
 * Classe représentant un résumé d'invité.
 * Cette classe est utilisée pour transférer les données d'un invité de manière simplifiée.
 */
final class GuestSummary
{
    private int $id;
    private string $name;
    private int $mediasCount;

    /**
     * Constructeur de la classe GuestSummary.
     *
     * @param int    $id          L'identifiant de l'invité
     * @param string $name        Le nom de l'invité
     * @param int    $mediasCount Le nombre de médias de l'invité
     */
    public function __construct(int $id, string $name, int $mediasCount)
    {
        $this->id = $id;
        $this->name = $name;
        $this->mediasCount = $mediasCount;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getMediasCount(): int
    {
        return $this->mediasCount;
    }
}
