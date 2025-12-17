<?php

namespace App\Collection;

use App\DTO\ExchangeRate\ExchangeRateResponseDTO;
use App\Entity\ExchangeRate;
use Doctrine\Common\Collections\ArrayCollection;

class ExchangeRateCollection
{
    private ArrayCollection $exchangeRates;

    public function __construct(array $exchangeRates = [])
    {
        $this->exchangeRates = new ArrayCollection($exchangeRates);
    }

    public function add(ExchangeRate $exchangeRate): void
    {
        $this->exchangeRates->add($exchangeRate);
    }

    public function remove(ExchangeRate $exchangeRate): void
    {
        $this->exchangeRates->removeElement($exchangeRate);
    }

    public function count(): int
    {
        return $this->exchangeRates->count();
    }

    public function isEmpty(): bool
    {
        return $this->exchangeRates->isEmpty();
    }

    /**
     * @return ExchangeRate[]
     */
    public function toArray(): array
    {
        return $this->exchangeRates->toArray();
    }

    /**
     * @return ExchangeRateResponseDTO[]
     */
    public function toDTOArray(): array
    {
        return array_map(
            fn(ExchangeRate $rate) => new ExchangeRateResponseDTO($rate),
            $this->exchangeRates->toArray()
        );
    }

    /**
     * @return array
     */
    public function toResponseArray(): array
    {
        return array_map(
            fn(ExchangeRateResponseDTO $dto) => $dto->toArray(),
            $this->toDTOArray()
        );
    }
}
