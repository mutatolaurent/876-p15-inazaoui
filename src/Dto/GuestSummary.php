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
    private string $email;
    private bool $isRevoked;

    /**
     * Constructeur de la classe GuestSummary.
     *
     * @param int    $id          L'identifiant de l'invité
     * @param string $name        Le nom de l'invité
     * @param int    $mediasCount Le nombre de médias de l'invité
     * @param string $email       L'adresse email de l'invité
     * @param bool   $isRevoked   Indique si l'accès de l'invité est révoqué
     */
    public function __construct(
        int $id,
        string $name,
        int $mediasCount,
        string $email = '',
        bool $isRevoked = false,
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->mediasCount = $mediasCount;
        $this->email = $email;
        $this->isRevoked = $isRevoked;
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

    public function getEmail(): string
    {
        return $this->email;
    }

    public function isRevoked(): bool
    {
        return $this->isRevoked;
    }
}
