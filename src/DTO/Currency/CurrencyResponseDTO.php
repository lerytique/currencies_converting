<?php

namespace App\DTO\Currency;

use App\Entity\Currency;

class CurrencyResponseDTO
{
    public int $id;
    public string $code;
    public string $name;
    public ?string $symbol;
    public bool $isActive;
    public ?string $createdAt;

    public function __construct(Currency $currency)
    {
        $this->id = $currency->getId();
        $this->code = $currency->getCode();
        $this->name = $currency->getName();
        $this->symbol = $currency->getSymbol();
        $this->isActive = $currency->isActive();
        $this->createdAt = $currency->getCreatedAt()?->format('Y-m-d H:i:s');
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'symbol' => $this->symbol,
            'isActive' => $this->isActive,
            'createdAt' => $this->createdAt,
        ];
    }
}

