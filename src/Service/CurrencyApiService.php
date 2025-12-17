<?php

namespace App\Service;

use App\Entity\Currency;
use App\Entity\ExchangeRate;
use App\Repository\CurrencyRepository;
use App\Repository\ExchangeRateRepository;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Log\LoggerInterface;
use RuntimeException;

class CurrencyApiService
{
    private Client $httpClient;
    private CurrencyRepository $currencyRepository;
    private ExchangeRateRepository $exchangeRateRepository;
    private ?LoggerInterface $logger;
    private string $apiKey;
    private string $baseUrl;
    private ?array $cachedCurrencies = null;
    private ?int $cacheTimestamp = null;
    private const CACHE_TTL = 3600;

    public function __construct(
        string                 $apiKey,
        string                 $baseUrl,
        CurrencyRepository     $currencyRepository,
        ExchangeRateRepository $exchangeRateRepository,
        ?LoggerInterface       $logger = null
    )
    {
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->httpClient = new Client([
            'timeout' => 30,
        ]);
        $this->currencyRepository = $currencyRepository;
        $this->exchangeRateRepository = $exchangeRateRepository;
        $this->logger = $logger;
    }

    /**
     * Получить список доступных валют из API (с кэшированием).
     * @param bool $forceRefresh Принудительно обновить кэш.
     * @return array
     * @throws GuzzleException
     */
    public function fetchAvailableCurrencies(bool $forceRefresh = false): array
    {
        if (!$forceRefresh && $this->cachedCurrencies !== null && $this->cacheTimestamp !== null) {
            $age = time() - $this->cacheTimestamp;
            if ($age < self::CACHE_TTL) {
                return $this->cachedCurrencies;
            }
        }

        try {
            $url = $this->baseUrl . '/currencies';
            $response = $this->httpClient->get($url, ['query' => ['apikey' => $this->apiKey]]);
            $data = json_decode($response->getBody()->getContents(), true);

            if (!isset($data['data'])) {
                throw new RuntimeException('Invalid API response format');
            }

            $this->cachedCurrencies = $data['data'];
            $this->cacheTimestamp = time();

            return $this->cachedCurrencies;
        } catch (GuzzleException $e) {
            $this->logError('Failed to fetch currencies', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Найти валюты по запросу (код или название)
     * @param string $query Поисковый запрос
     * @param int $limit Максимальное количество результатов
     * @return array Массив найденных валют в формате ['code' => 'USD', 'name' => 'United States Dollar', 'symbol' => '$']
     * @throws GuzzleException
     * @throws Exception
     */
    public function searchCurrencies(string $query, int $limit = 20): array
    {
        $query = trim($query);

        if (empty($query)) {
            return [];
        }

        try {
            $allCurrencies = $this->fetchAvailableCurrencies();

            if (empty($allCurrencies)) {
                $this->logError('No currencies available from API', [
                    'query' => $query,
                    'currenciesType' => gettype($allCurrencies),
                ]);
                return [];
            }

            $queryUpper = strtoupper($query);
            $exactMatches = [];
            $partialMatches = [];

            foreach ($allCurrencies as $code => $currencyData) {
                if (empty($code)) {
                    continue;
                }

                $name = is_array($currencyData) ? ($currencyData['name'] ?? '') : (string)$currencyData;
                $symbol = is_array($currencyData) ? ($currencyData['symbol'] ?? ($currencyData['symbol_native'] ?? null)) : null;

                if (empty($name)) {
                    continue;
                }

                $codeUpper = strtoupper((string)$code);
                $nameUpper = strtoupper((string)$name);

                $currencySymbol = $symbol ?? $this->getCurrencySymbol((string)$code);

                if ($codeUpper === $queryUpper) {
                    $exactMatches[] = [
                        'code' => (string)$code,
                        'name' => (string)$name,
                        'symbol' => $currencySymbol,
                    ];
                } elseif (str_starts_with($codeUpper, $queryUpper)) {
                    $exactMatches[] = [
                        'code' => (string)$code,
                        'name' => (string)$name,
                        'symbol' => $currencySymbol,
                    ];
                } elseif (str_contains($codeUpper, $queryUpper) || str_contains($nameUpper, $queryUpper)) {
                    $partialMatches[] = [
                        'code' => (string)$code,
                        'name' => (string)$name,
                        'symbol' => $currencySymbol,
                    ];
                }
            }

            $results = array_merge($exactMatches, $partialMatches);

            $this->logWarning('Currency search completed', [
                'query' => $query,
                'resultsCount' => count($results),
                'totalCurrencies' => count($allCurrencies),
            ]);

            return array_slice($results, 0, $limit);
        } catch (GuzzleException $e) {
            $this->logError('Failed to search currencies (GuzzleException)', [
                'error' => $e->getMessage(),
                'query' => $query,
                'trace' => substr($e->getTraceAsString(), 0, 500),
            ]);
            throw $e;
        } catch (Exception $e) {
            $this->logError('Failed to search currencies (Exception)', [
                'error' => $e->getMessage(),
                'query' => $query,
                'type' => get_class($e),
                'trace' => substr($e->getTraceAsString(), 0, 500),
            ]);
            throw $e;
        }
    }

    /**
     * Форматировать список валют для поиска
     * @param array $currencies Массив валют от API
     * @return array
     */
    private function formatCurrenciesForSearch(array $currencies): array
    {
        $result = [];
        foreach ($currencies as $code => $currencyData) {
            $name = is_array($currencyData) ? ($currencyData['name'] ?? '') : (string)$currencyData;
            $symbol = is_array($currencyData) ? ($currencyData['symbol'] ?? ($currencyData['symbol_native'] ?? null)) : null;

            $result[] = [
                'code' => (string)$code,
                'name' => (string)$name,
                'symbol' => $symbol ?? $this->getCurrencySymbol((string)$code),
            ];
        }
        return $result;
    }

    /**
     * Получить символ валюты по коду (базовая реализация)
     * @param string $code Код валюты
     * @return string|null
     */
    private function getCurrencySymbol(string $code): ?string
    {
        $symbols = [
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'JPY' => '¥',
            'CNY' => '¥',
            'RUB' => '₽',
            'INR' => '₹',
            'BRL' => 'R$',
            'CAD' => 'C$',
            'AUD' => 'A$',
            'CHF' => 'Fr',
            'SEK' => 'kr',
            'NOK' => 'kr',
            'DKK' => 'kr',
            'PLN' => 'zł',
            'TRY' => '₺',
            'ZAR' => 'R',
            'MXN' => '$',
            'SGD' => 'S$',
            'HKD' => 'HK$',
            'NZD' => 'NZ$',
            'KZT' => '₸',
            'AED' => 'د.إ',
            'ARS' => '$',
            'BGN' => 'лв',
            'CLP' => '$',
            'COP' => '$',
            'CZK' => 'Kč',
            'EGP' => '£',
            'HUF' => 'Ft',
            'IDR' => 'Rp',
            'ILS' => '₪',
            'KRW' => '₩',
            'MYR' => 'RM',
            'PHP' => '₱',
            'PKR' => '₨',
            'RON' => 'lei',
            'THB' => '฿',
            'TWD' => 'NT$',
            'UAH' => '₴',
        ];

        return $symbols[strtoupper($code)] ?? null;
    }

    /**
     * Получить курсы валют для базовой валюты.
     * @param string $baseCurrency Код базовой валюты (например, 'USD').
     * @param array|null $targetCurrencies Массив кодов целевых валют (null = все доступные).
     * @param DateTimeInterface|null $date Дата курса (null = текущая дата).
     * @return array
     * @throws GuzzleException
     */
    public function fetchExchangeRates(
        string             $baseCurrency,
        ?array             $targetCurrencies = null,
        ?DateTimeInterface $date = null
    ): array
    {
        try {
            $params = [
                'base_currency' => strtoupper($baseCurrency),
            ];

            if (!empty($targetCurrencies)) {
                $params['currencies'] = implode(',', array_map('strtoupper', $targetCurrencies));
            }

            $today = new DateTime();
            $today->setTime(0, 0);

            if ($date !== null) {
                $requestedDate = clone $date;
                $requestedDate->setTime(0, 0);
                $isToday = ($requestedDate->format('Y-m-d') === $today->format('Y-m-d'));

                if (!$isToday) {
                    $params['date'] = $date->format('Y-m-d');
                }
            } else {
                $isToday = true;
            }

            $params['apikey'] = $this->apiKey;

            $endpoint = $isToday ? '/latest' : '/historical';
            $url = $this->baseUrl . $endpoint;

            $this->logWarning('Fetching exchange rates', [
                'endpoint' => $endpoint,
                'baseCurrency' => $baseCurrency,
                'date' => $date ? $date->format('Y-m-d') : 'today',
                'isToday' => $isToday,
            ]);

            $response = $this->httpClient->get($url, ['query' => $params]);
            $responseBody = $response->getBody()->getContents();
            $data = json_decode($responseBody, true);

            if (isset($data['message']) && isset($data['errors'])) {
                $errorMsg = $data['message'] . ': ' . json_encode($data['errors']);
                $this->logError('API validation error', [
                    'url' => $url,
                    'params' => $params,
                    'error' => $errorMsg,
                ]);
                throw new RuntimeException($errorMsg);
            }

            if (isset($data['data']) && is_array($data['data'])) {
                if (!$isToday && $date !== null) {
                    $dateKey = $date->format('Y-m-d');
                    if (isset($data['data'][$dateKey])) {
                        return $data['data'][$dateKey];
                    }
                    $this->logWarning('Historical data structure unexpected', [
                        'expectedDate' => $dateKey,
                        'availableKeys' => array_keys($data['data']),
                    ]);
                }
                return $data['data'];
            }

            $this->logError('Invalid API response format', [
                'url' => $url,
                'params' => $params,
                'response' => substr($responseBody, 0, 500),
                'parsedData' => $data,
            ]);
            throw new RuntimeException('Invalid API response format: ' . substr($responseBody, 0, 200));
        } catch (GuzzleException $e) {
            $this->logError('Failed to fetch exchange rates', [
                'error' => $e->getMessage(),
                'baseCurrency' => $baseCurrency,
            ]);
            throw $e;
        }
    }

    /**
     * Обновить курсы валют для всех активных валют в базе данных
     * @param DateTimeInterface|null $date Дата курса (null = текущая дата)
     * @return int Количество обновленных курсов
     * @throws GuzzleException
     */
    public function updateExchangeRates(?DateTimeInterface $date = null): int
    {
        $date = $this->prepareDate($date);

        $supportedCurrencies = $this->getSupportedCurrencyCodes();

        $allCurrencies = $this->currencyRepository->findActive();
        $supportedCurrenciesFromDb = array_filter($allCurrencies, function (Currency $currency) use ($supportedCurrencies) {
            return in_array(strtoupper($currency->getCode()), $supportedCurrencies, true);
        });

        if (empty($supportedCurrenciesFromDb)) {
            $this->logWarning('No supported active currencies found', [
                'totalCurrencies' => count($allCurrencies),
                'supportedCurrenciesCount' => count($supportedCurrencies),
            ]);
            return 0;
        }

        $updatedCount = 0;
        foreach ($supportedCurrenciesFromDb as $baseCurrency) {
            $updatedCount += $this->updateRatesForBaseCurrency($baseCurrency, $supportedCurrenciesFromDb, $supportedCurrencies, $date);
        }

        return $updatedCount;
    }

    /**
     * Получить список кодов валют, поддерживаемых API
     * @return array Массив кодов валют (например, ['USD', 'EUR', 'RUB'])
     * @throws GuzzleException
     */
    private function getSupportedCurrencyCodes(): array
    {
        try {
            $availableCurrencies = $this->fetchAvailableCurrencies();
            return array_keys($availableCurrencies);
        } catch (Exception $e) {
            $this->logError('Failed to fetch supported currencies, using empty list', [
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Подготовить дату для обновления курсов.
     */
    private function prepareDate(?DateTimeInterface $date): DateTimeInterface
    {
        $resultDate = $date ?? new DateTime();

        $resultDate = DateTime::createFromFormat('Y-m-d', $resultDate->format('Y-m-d'));
        $today = new DateTime();
        $today = DateTime::createFromFormat('Y-m-d', $today->format('Y-m-d'));

        if ($resultDate > $today) {
            $this->logWarning('Date is in the future, using today instead', [
                'requestedDate' => $resultDate->format('Y-m-d'),
                'today' => $today->format('Y-m-d'),
            ]);
            return $today;
        }

        return $resultDate;
    }

    /**
     * Обновить курсы для одной базовой валюты
     * @param Currency $baseCurrency Базовая валюта
     * @param array $allCurrencies Все активные валюты из БД (уже отфильтрованные по поддерживаемым)
     * @param array $supportedCurrencyCodes Массив кодов поддерживаемых валют
     * @param DateTimeInterface $date Дата курса
     * @return int Количество обновленных курсов
     * @throws GuzzleException
     */
    private function updateRatesForBaseCurrency(
        Currency          $baseCurrency,
        array             $allCurrencies,
        array             $supportedCurrencyCodes,
        DateTimeInterface $date
    ): int
    {
        try {
            $targetCodes = $this->getTargetCurrencyCodes($baseCurrency, $allCurrencies, $supportedCurrencyCodes);
            if (empty($targetCodes)) {
                $this->logWarning('No target currencies for base currency', [
                    'baseCurrency' => $baseCurrency->getCode(),
                ]);
                return 0;
            }

            $this->logWarning('Fetching rates', [
                'baseCurrency' => $baseCurrency->getCode(),
                'targetCodes' => $targetCodes,
                'date' => $date->format('Y-m-d'),
            ]);

            $rates = $this->fetchExchangeRates($baseCurrency->getCode(), $targetCodes, $date);

            $this->logWarning('Rates fetched', [
                'baseCurrency' => $baseCurrency->getCode(),
                'ratesCount' => count($rates),
                'rateCodes' => array_keys($rates),
            ]);

            $updatedCount = $this->saveExchangeRates($baseCurrency, $rates, $date);
            $this->exchangeRateRepository->flush();

            return $updatedCount;
        } catch (RuntimeException $e) {
            if (str_contains($e->getMessage(), 'base currency is invalid')) {
                $this->logWarning('Currency not supported as base currency by API', [
                    'currency' => $baseCurrency->getCode(),
                    'error' => $e->getMessage(),
                ]);
                return 0;
            }

            $this->logError('Failed to update rates for currency', [
                'currency' => $baseCurrency->getCode(),
                'error' => $e->getMessage(),
            ]);
            return 0;
        } catch (Exception $e) {
            $this->logError('Failed to update rates for currency', [
                'currency' => $baseCurrency->getCode(),
                'error' => $e->getMessage(),
                'trace' => substr($e->getTraceAsString(), 0, 500),
            ]);
            return 0;
        }
    }

    /**
     * Получить коды целевых валют (исключая базовую, только поддерживаемые API)
     * @param Currency $baseCurrency Базовая валюта
     * @param array $allCurrencies Все валюты
     * @param array $supportedCurrencyCodes Массив кодов поддерживаемых валют
     * @return array Массив кодов валют
     */
    private function getTargetCurrencyCodes(Currency $baseCurrency, array $allCurrencies, array $supportedCurrencyCodes): array
    {
        $targetCurrencies = array_filter($allCurrencies, function ($currency) use ($baseCurrency, $supportedCurrencyCodes) {
            return $currency->getId() !== $baseCurrency->getId()
                && in_array(strtoupper($currency->getCode()), $supportedCurrencyCodes, true);
        });

        return array_map(function ($currency) {
            return $currency->getCode();
        }, $targetCurrencies);
    }

    /**
     * Сохранить курсы валют для базовой валюты
     * @param Currency $baseCurrency Базовая валюта
     * @param array $rates Массив курсов [код_валюты => курс]
     * @param DateTimeInterface $date Дата курса
     * @return int Количество сохраненных курсов
     */
    private function saveExchangeRates(
        Currency          $baseCurrency,
        array             $rates,
        DateTimeInterface $date
    ): int
    {
        $savedCount = 0;

        if (empty($rates)) {
            $this->logWarning('No rates returned from API', [
                'baseCurrency' => $baseCurrency->getCode(),
                'date' => $date->format('Y-m-d'),
            ]);
            return 0;
        }

        $this->logWarning('Rates received from API', [
            'baseCurrency' => $baseCurrency->getCode(),
            'date' => $date->format('Y-m-d'),
            'ratesCount' => count($rates),
            'rateCodes' => array_keys($rates),
        ]);

        foreach ($rates as $targetCode => $rate) {
            $targetCurrency = $this->currencyRepository->findByCode($targetCode);
            if (!$targetCurrency) {
                $this->logWarning('Target currency not found in DB', [
                    'code' => $targetCode,
                    'baseCurrency' => $baseCurrency->getCode(),
                ]);
                continue;
            }

            $this->createOrUpdateExchangeRate($baseCurrency, $targetCurrency, (string)$rate, $date);
            $savedCount++;
        }

        $this->logWarning('Rates saved', [
            'baseCurrency' => $baseCurrency->getCode(),
            'date' => $date->format('Y-m-d'),
            'savedCount' => $savedCount,
        ]);

        return $savedCount;
    }

    /**
     * Создать или обновить курс валюты
     * @param Currency $baseCurrency Базовая валюта
     * @param Currency $targetCurrency Целевая валюта
     * @param string $rate Значение курса
     * @param DateTimeInterface $date Дата курса
     */
    private function createOrUpdateExchangeRate(
        Currency          $baseCurrency,
        Currency          $targetCurrency,
        string            $rate,
        DateTimeInterface $date
    ): void
    {
        $normalizedDate = DateTime::createFromFormat('Y-m-d', $date->format('Y-m-d'));

        $exchangeRate = $this->exchangeRateRepository->findByCurrenciesAndDate(
            $baseCurrency,
            $targetCurrency,
            $normalizedDate
        );

        if ($exchangeRate === null) {
            $exchangeRate = $this->createNewExchangeRate($baseCurrency, $targetCurrency, $normalizedDate);
        }

        $exchangeRate->setRate($rate);
        $exchangeRate->setUpdatedAt(new DateTimeImmutable());
        $this->exchangeRateRepository->save($exchangeRate);
    }

    /**
     * Создать новый курс валюты
     * @param Currency $baseCurrency Базовая валюта
     * @param Currency $targetCurrency Целевая валюта
     * @param DateTimeInterface $date Дата курса
     * @return ExchangeRate
     */
    private function createNewExchangeRate(
        Currency          $baseCurrency,
        Currency          $targetCurrency,
        DateTimeInterface $date
    ): ExchangeRate
    {
        $exchangeRate = new ExchangeRate();
        $exchangeRate->setBaseCurrency($baseCurrency);
        $exchangeRate->setTargetCurrency($targetCurrency);

        $normalizedDate = DateTime::createFromFormat('Y-m-d', $date->format('Y-m-d'));
        $exchangeRate->setDate($normalizedDate);

        return $exchangeRate;
    }

    private function logError(string $message, array $context = []): void
    {
        $this->logger?->error($message, $context);
    }

    private function logWarning(string $message = 'No active currencies found', array $context = []): void
    {
        $this->logger?->warning($message, $context);
    }
}

