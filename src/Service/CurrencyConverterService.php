<?php

namespace App\Service;

use App\Entity\Currency;
use App\Repository\CurrencyRepository;
use App\Repository\ExchangeRateRepository;
use DateTimeInterface;
use InvalidArgumentException;

class CurrencyConverterService
{
    private CurrencyRepository $currencyRepository;
    private ExchangeRateRepository $exchangeRateRepository;

    public function __construct(
        CurrencyRepository $currencyRepository,
        ExchangeRateRepository $exchangeRateRepository
    ) {
        $this->currencyRepository = $currencyRepository;
        $this->exchangeRateRepository = $exchangeRateRepository;
    }

    /**
     * Конвертировать сумму из одной валюты в другую
     *
     * @param float|int|string $amount Сумма для конвертации
     * @param string $fromCurrency Код исходной валюты
     * @param string $toCurrency Код целевой валюты
     * @param DateTimeInterface|null $date Дата курса (null = последний доступный)
     * @return string Результат конвертации
     * @throws InvalidArgumentException
     */
    public function convert(
        float|int|string $amount,
        string $fromCurrency,
        string $toCurrency,
        ?DateTimeInterface $date = null
    ): string
    {
        if ($this->isSameCurrency($fromCurrency, $toCurrency)) {
            return (string)$amount;
        }

        [$from, $to] = $this->validateAndGetCurrencies($fromCurrency, $toCurrency);

        // Прямая конвертация
        $result = $this->convertDirect($amount, $from, $to, $date);
        if ($result !== null) {
            return $result;
        }

        // Обратная конвертация
        $result = $this->convertReverse($amount, $from, $to, $date);
        if ($result !== null) {
            return $result;
        }

        // Конвертация через промежуточные валюты
        $result = $this->convertViaIntermediate($amount, $fromCurrency, $toCurrency, $date);
        if ($result !== null) {
            return $result;
        }

        throw new InvalidArgumentException(
            "Exchange rate not found for $fromCurrency to $toCurrency"
        );
    }

    /**
     * Проверить, являются ли валюты одинаковыми
     */
    private function isSameCurrency(string $fromCurrency, string $toCurrency): bool
    {
        return $fromCurrency === $toCurrency;
    }

    /**
     * Валидировать и получить объекты валют
     * @return Currency[] [from, to]
     * @throws InvalidArgumentException
     */
    private function validateAndGetCurrencies(string $fromCurrency, string $toCurrency): array
    {
        $from = $this->currencyRepository->findByCode($fromCurrency);
        if (!$from) {
            throw new InvalidArgumentException("Currency '$fromCurrency' not found");
        }

        $to = $this->currencyRepository->findByCode($toCurrency);
        if (!$to) {
            throw new InvalidArgumentException("Currency '$toCurrency' not found");
        }

        if (!$from->isActive() || !$to->isActive()) {
            throw new InvalidArgumentException("One or both currencies are not active");
        }

        return [$from, $to];
    }

    /**
     * Прямая конвертация (если есть прямой курс)
     * @param float|int|string $amount Сумма
     * @param Currency $from Исходная валюта
     * @param Currency $to Целевая валюта
     * @param DateTimeInterface|null $date Дата курса
     * @return string|null Результат конвертации или null, если курс не найден
     */
    private function convertDirect(
        float|int|string $amount,
        Currency $from,
        Currency $to,
        ?DateTimeInterface $date
    ): ?string
    {
        $rate = $this->exchangeRateRepository->findLatestRate($from, $to, $date);
        if (!$rate) {
            return null;
        }

        $result = bcmul((string)$amount, $rate->getRate(), 8);
        return $this->formatResult($result);
    }

    /**
     * Обратная конвертация (используя обратный курс)
     * @param float|int|string $amount Сумма
     * @param Currency $from Исходная валюта
     * @param Currency $to Целевая валюта
     * @param DateTimeInterface|null $date Дата курса
     * @return string|null Результат конвертации или null, если курс не найден
     */
    private function convertReverse(
        float|int|string $amount,
        Currency $from,
        Currency $to,
        ?DateTimeInterface $date
    ): ?string
    {
        $reverseRate = $this->exchangeRateRepository->findLatestRate($to, $from, $date);
        if (!$reverseRate) {
            return null;
        }

        $invertedRate = bcdiv('1', $reverseRate->getRate(), 8);
        $result = bcmul((string)$amount, $invertedRate, 8);
        return $this->formatResult($result);
    }

    /**
     * Конвертация через промежуточную валюту (USD, EUR)
     * @param float|int|string $amount Сумма
     * @param string $fromCurrency Код исходной валюты
     * @param string $toCurrency Код целевой валюты
     * @param DateTimeInterface|null $date Дата курса
     * @return string|null Результат конвертации или null, если не удалось
     */
    private function convertViaIntermediate(
        float|int|string $amount,
        string $fromCurrency,
        string $toCurrency,
        ?DateTimeInterface $date
    ): ?string
    {
        $intermediateCurrencies = ['USD', 'EUR'];

        foreach ($intermediateCurrencies as $intermediateCode) {
            if ($this->canUseIntermediateCurrency($fromCurrency, $toCurrency, $intermediateCode)) {
                $result = $this->tryConvertViaCurrency($amount, $fromCurrency, $toCurrency, $intermediateCode, $date);
                if ($result !== null) {
                    return $result;
                }
            }
        }

        return null;
    }

    /**
     * Проверить, можно ли использовать промежуточную валюту
     */
    private function canUseIntermediateCurrency(
        string $fromCurrency,
        string $toCurrency,
        string $intermediateCode
    ): bool
    {
        if ($fromCurrency === $intermediateCode || $toCurrency === $intermediateCode) {
            return false;
        }

        $intermediateCurrency = $this->currencyRepository->findByCode($intermediateCode);
        return $intermediateCurrency !== null && $intermediateCurrency->isActive();
    }

    /**
     * Попытаться конвертировать через промежуточную валюту
     * @param float|int|string $amount Сумма
     * @param string $fromCurrency Код исходной валюты
     * @param string $toCurrency Код целевой валюты
     * @param string $intermediateCode Код промежуточной валюты
     * @param DateTimeInterface|null $date Дата курса
     * @return string|null Результат конвертации или null, если не удалось
     */
    private function tryConvertViaCurrency(
        float|int|string $amount,
        string $fromCurrency,
        string $toCurrency,
        string $intermediateCode,
        ?DateTimeInterface $date
    ): ?string
    {
        try {
            $amountInIntermediate = $this->convert($amount, $fromCurrency, $intermediateCode, $date);
            return $this->convert($amountInIntermediate, $intermediateCode, $toCurrency, $date);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * Форматировать результат конвертации (убрать лишние нули)
     */
    private function formatResult(string $result): string
    {
        return rtrim(rtrim($result, '0'), '.');
    }
}
