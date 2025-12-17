<?php

namespace App\Service\ExchangeRate;

use App\Collection\ExchangeRateCollection;
use App\DTO\ExchangeRate\ExchangeRateListDTO;
use App\Repository\ExchangeRateRepository;
use DateTime;
use DateTimeInterface;

readonly class ExchangeRateService
{
    public function __construct(
        private ExchangeRateRepository $exchangeRateRepository
    )
    {
    }

    /**
     * Получить курсы валют на указанную дату.
     */
    public function getExchangeRatesByDate(DateTimeInterface $date): ExchangeRateListDTO
    {
        $rates = $this->exchangeRateRepository->findRatesByDate($date);
        $collection = new ExchangeRateCollection($rates);

        return new ExchangeRateListDTO($collection, $date);
    }

    /**
     * Получить курсы валют на текущую дату.
     */
    public function getCurrentExchangeRates(): ExchangeRateListDTO
    {
        return $this->getExchangeRatesByDate(new DateTime());
    }
}
