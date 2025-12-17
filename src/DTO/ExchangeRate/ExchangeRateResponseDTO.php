<?php

namespace App\DTO\ExchangeRate;

use App\Entity\ExchangeRate;

class ExchangeRateResponseDTO
{
    public int $id;
    public array $baseCurrency;
    public array $targetCurrency;
    public string $rate;
    public string $date;
    public string $updatedAt;

    public function __construct(ExchangeRate $exchangeRate)
    {
        $this->id = $exchangeRate->getId();
        $this->baseCurrency = [
            'code' => $exchangeRate->getBaseCurrency()->getCode(),
            'name' => $exchangeRate->getBaseCurrency()->getName(),
        ];
        $this->targetCurrency = [
            'code' => $exchangeRate->getTargetCurrency()->getCode(),
            'name' => $exchangeRate->getTargetCurrency()->getName(),
        ];
        $this->rate = $exchangeRate->getRate();
        $this->date = $exchangeRate->getDate()->format('Y-m-d');
        $this->updatedAt = $exchangeRate->getUpdatedAt()->format('Y-m-d H:i:s');
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'baseCurrency' => $this->baseCurrency,
            'targetCurrency' => $this->targetCurrency,
            'rate' => $this->rate,
            'date' => $this->date,
            'updatedAt' => $this->updatedAt,
        ];
    }
}

