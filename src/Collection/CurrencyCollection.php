<?php

namespace App\Collection;

use App\DTO\Currency\CurrencyResponseDTO;
use App\Entity\Currency;
use Doctrine\Common\Collections\ArrayCollection;

class CurrencyCollection
{
    private ArrayCollection $currencies;

    public function __construct(array $currencies = [])
    {
        $this->currencies = new ArrayCollection($currencies);
    }

    public function add(Currency $currency): void
    {
        $this->currencies->add($currency);
    }

    public function remove(Currency $currency): void
    {
        $this->currencies->removeElement($currency);
    }

    public function count(): int
    {
        return $this->currencies->count();
    }

    public function isEmpty(): bool
    {
        return $this->currencies->isEmpty();
    }

    /**
     * @return Currency[]
     */
    public function toArray(): array
    {
        return $this->currencies->toArray();
    }

    /**
     * @return CurrencyResponseDTO[]
     */
    public function toDTOArray(): array
    {
        return array_map(
            fn(Currency $currency) => new CurrencyResponseDTO($currency),
            $this->currencies->toArray()
        );
    }

    /**
     * @return array
     */
    public function toResponseArray(): array
    {
        return array_map(
            fn(CurrencyResponseDTO $dto) => $dto->toArray(),
            $this->toDTOArray()
        );
    }
}
