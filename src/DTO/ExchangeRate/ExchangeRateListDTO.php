<?php

namespace App\DTO\ExchangeRate;

use App\Collection\ExchangeRateCollection;
use DateTimeInterface;

class ExchangeRateListDTO
{
    public string $date;
    public array $rates;
    public int $count;

    public function __construct(ExchangeRateCollection $collection, DateTimeInterface $date)
    {
        $this->date = $date->format('Y-m-d');
        $this->rates = $collection->toResponseArray();
        $this->count = $collection->count();
    }

    public function toArray(): array
    {
        return [
            'date' => $this->date,
            'rates' => $this->rates,
            'count' => $this->count,
        ];
    }
}

