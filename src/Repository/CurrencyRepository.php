<?php

namespace App\Repository;

use App\Entity\Currency;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository для работы с валютами как с in-memory коллекцией
 * @extends ServiceEntityRepository<Currency>
 */
class CurrencyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Currency::class);
    }

    /**
     * Найти все валюты
     * 
     * @return Currency[]
     */
    public function findAll(): array
    {
        return parent::findAll();
    }

    /**
     * Найти валюту по ID
     */
    public function findById(int $id): ?Currency
    {
        return $this->find($id);
    }

    /**
     * Найти валюту по коду
     */
    public function findByCode(string $code): ?Currency
    {
        return $this->findOneBy(['code' => strtoupper($code)]);
    }

    /**
     * Найти все активные валюты
     * 
     * @return Currency[]
     */
    public function findActive(): array
    {
        return $this->findBy(['isActive' => true], ['code' => 'ASC']);
    }

    /**
     * Найти все неактивные валюты
     * 
     * @return Currency[]
     */
    public function findInactive(): array
    {
        return $this->findBy(['isActive' => false], ['code' => 'ASC']);
    }

    /**
     * Сохранить валюту (add в коллекцию)
     */
    public function save(Currency $currency): void
    {
        $this->getEntityManager()->persist($currency);
    }

    /**
     * Удалить валюту (remove из коллекции)
     */
    public function remove(Currency $currency): void
    {
        $this->getEntityManager()->remove($currency);
    }

    /**
     * Применить изменения (flush коллекции)
     */
    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }

    /**
     * Проверить существование валюты с указанным кодом
     */
    public function existsByCode(string $code): bool
    {
        return $this->findByCode($code) !== null;
    }
}
