<?php

namespace App\Repository;

use App\Entity\Currency;
use App\Entity\ExchangeRate;
use DateTime;
use DateTimeInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository для работы с курсами валют как с in-memory коллекцией
 * 
 * @extends ServiceEntityRepository<ExchangeRate>
 */
class ExchangeRateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ExchangeRate::class);
    }

    /**
     * Найти все курсы.
     * @return ExchangeRate[]
     */
    public function findAll(): array
    {
        return parent::findAll();
    }

    /**
     * Найти курс для пары валют на указанную дату.
     * @param Currency $baseCurrency
     * @param Currency $targetCurrency
     * @param DateTimeInterface $date
     * @return ExchangeRate|null
     */
    public function findByCurrenciesAndDate(
        Currency $baseCurrency,
        Currency $targetCurrency,
        DateTimeInterface $date
    ): ?ExchangeRate {
        return $this->findOneBy([
            'baseCurrency' => $baseCurrency,
            'targetCurrency' => $targetCurrency,
            'date' => $date,
        ]);
    }

    /**
     * Находит последний доступный курс для пары валют и возвращает самый свежий.
     * @param Currency $baseCurrency
     * @param Currency $targetCurrency
     * @param DateTimeInterface|null $date
     * @return ExchangeRate|null
     */
    public function findLatestRate(
        Currency $baseCurrency,
        Currency $targetCurrency,
        ?DateTimeInterface $date = null
    ): ?ExchangeRate {
        if ($date === null) {
            $date = new DateTime();
        }

        // Находим все курсы для пары валют (как в коллекции)
        $allRates = $this->findBy([
            'baseCurrency' => $baseCurrency,
            'targetCurrency' => $targetCurrency,
        ], ['date' => 'DESC']);

        // Фильтруем в памяти (как в коллекции) и возвращаем первый подходящий
        foreach ($allRates as $rate) {
            if ($rate->getDate() <= $date) {
                return $rate;
            }
        }

        return null;
    }

    /**
     * Найти все курсы на указанную дату.
     * @return ExchangeRate[]
     */
    public function findByDate(DateTimeInterface $date): array
    {
        return $this->findBy(['date' => $date], [
            'baseCurrency' => 'ASC',
            'targetCurrency' => 'ASC',
        ]);
    }

    /**
     * Найти все курсы на указанную дату (алиас для совместимости).
     * @return ExchangeRate[]
     */
    public function findRatesByDate(DateTimeInterface $date): array
    {
        return $this->findByDate($date);
    }

    /**
     * Найти все курсы для базовой валюты.
     * @return ExchangeRate[]
     */
    public function findByBaseCurrency(Currency $baseCurrency): array
    {
        return $this->findBy(['baseCurrency' => $baseCurrency], [
            'date' => 'DESC',
            'targetCurrency' => 'ASC',
        ]);
    }

    /**
     * Найти все курсы для целевой валюты.
     * @return ExchangeRate[]
     */
    public function findByTargetCurrency(Currency $targetCurrency): array
    {
        return $this->findBy(['targetCurrency' => $targetCurrency], [
            'date' => 'DESC',
            'baseCurrency' => 'ASC',
        ]);
    }

    /**
     * Найти все курсы для валюты (как базовой, так и целевой).
     * @return ExchangeRate[]
     */
    public function findByCurrency(Currency $currency): array
    {
        $asBase = $this->findByBaseCurrency($currency);
        $asTarget = $this->findByTargetCurrency($currency);

        return array_merge($asBase, $asTarget);
    }

    /**
     * Сохранить курс (add в коллекцию).
     * @param ExchangeRate $exchangeRate
     * @return void
     */
    public function save(ExchangeRate $exchangeRate): void
    {
        $this->getEntityManager()->persist($exchangeRate);
    }

    /**
     * Удалить курс (remove из коллекции).
     * @param ExchangeRate $exchangeRate
     * @return void
     */
    public function remove(ExchangeRate $exchangeRate): void
    {
        $this->getEntityManager()->remove($exchangeRate);
    }

    /**
     * Применить изменения (flush коллекции).
     * @return void
     */
    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }
}
