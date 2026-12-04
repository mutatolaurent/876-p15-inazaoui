<?php

namespace App\Dto;

final class GuestSummary
{
    private int $id;
    private string $name;
    private int $mediasCount;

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
