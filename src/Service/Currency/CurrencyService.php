<?php

namespace App\Service\Currency;

use App\Collection\CurrencyCollection;
use App\DTO\Currency\CurrencyCreateDTO;
use App\DTO\Currency\CurrencyResponseDTO;
use App\DTO\Currency\CurrencyUpdateDTO;
use App\Entity\Currency;
use App\Exception\CurrencyAlreadyExistsException;
use App\Exception\CurrencyNotFoundException;
use App\Repository\CurrencyRepository;
use InvalidArgumentException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

readonly class CurrencyService
{
    public function __construct(
        private CurrencyRepository $currencyRepository,
        private ValidatorInterface $validator
    )
    {
    }

    /**
     * Получить все валюты.
     * @return CurrencyCollection
     */
    public function getAllCurrencies(): CurrencyCollection
    {
        $currencies = $this->currencyRepository->findAll();
        return new CurrencyCollection($currencies);
    }

    /**
     * Получить валюту по ID.
     * @throws CurrencyNotFoundException
     */
    public function getCurrencyById(int $id): Currency
    {
        $currency = $this->currencyRepository->findById($id);
        if (!$currency) {
            throw new CurrencyNotFoundException($id);
        }

        return $currency;
    }

    /**
     * Создать новую валюту.
     * @throws CurrencyAlreadyExistsException
     */
    public function createCurrency(CurrencyCreateDTO $dto): CurrencyResponseDTO
    {
        if ($this->currencyRepository->existsByCode($dto->code)) {
            throw new CurrencyAlreadyExistsException($dto->code);
        }

        $currency = new Currency();
        $currency->setCode($dto->code);
        $currency->setName($dto->name);
        if ($dto->symbol !== null) {
            $currency->setSymbol($dto->symbol);
        }

        $errors = $this->validator->validate($currency);
        if (count($errors) > 0) {
            throw new InvalidArgumentException('Validation failed: ' . $errors);
        }

        $this->currencyRepository->save($currency);
        $this->currencyRepository->flush();

        return new CurrencyResponseDTO($currency);
    }

    /**
     * Обновить валюту.
     * @throws CurrencyNotFoundException
     */
    public function updateCurrency(int $id, CurrencyUpdateDTO $dto): CurrencyResponseDTO
    {
        $currency = $this->getCurrencyById($id);

        if ($dto->name !== null) {
            $currency->setName($dto->name);
        }
        if ($dto->symbol !== null) {
            $currency->setSymbol($dto->symbol);
        }
        if ($dto->isActive !== null) {
            $currency->setIsActive($dto->isActive);
        }

        $errors = $this->validator->validate($currency);
        if (count($errors) > 0) {
            throw new InvalidArgumentException('Validation failed: ' . $errors);
        }

        $this->currencyRepository->flush();

        return new CurrencyResponseDTO($currency);
    }

    /**
     * Удалить валюту.
     * @throws CurrencyNotFoundException
     */
    public function deleteCurrency(int $id): void
    {
        $currency = $this->getCurrencyById($id);
        $this->currencyRepository->remove($currency);
        $this->currencyRepository->flush();
    }
}
