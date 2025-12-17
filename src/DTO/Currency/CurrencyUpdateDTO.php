<?php

namespace App\DTO\Currency;

use Symfony\Component\Validator\Constraints as Assert;

class CurrencyUpdateDTO
{
    #[Assert\Length(max: 100)]
    public ?string $name = null;

    #[Assert\Length(max: 10)]
    public ?string $symbol = null;

    public ?bool $isActive = null;

    public function __construct(?array $data = null)
    {
        if ($data !== null) {
            $this->name = $data['name'] ?? null;
            $this->symbol = $data['symbol'] ?? null;
            $this->isActive = isset($data['isActive']) ? (bool)$data['isActive'] : null;
        }
    }

    public function hasUpdates(): bool
    {
        return $this->name !== null || $this->symbol !== null || $this->isActive !== null;
    }
}

