<?php

namespace App\Controller\Admin;

use App\Service\CurrencyApiService;
use App\Service\ExchangeRate\ExchangeRateService;
use DateTime;
use Exception;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/exchange-rates', name: 'admin_exchange_rates_')]
class ExchangeRateAdminController extends AbstractController
{
    public function __construct(
        private readonly ExchangeRateService $exchangeRateService,
        private readonly CurrencyApiService $currencyApiService
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $dateParam = $request->query->get('date');
        
        try {
            if ($dateParam) {
                $date = DateTime::createFromFormat('Y-m-d', $dateParam);
                if ($date === false) {
                    return $this->json([
                        'error' => 'Invalid date format. Use Y-m-d format'
                    ], Response::HTTP_BAD_REQUEST);
                }
                $dto = $this->exchangeRateService->getExchangeRatesByDate($date);
            } else {
                $dto = $this->exchangeRateService->getCurrentExchangeRates();
            }

            return $this->json($dto->toArray());
        } catch (Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/update', name: 'update', methods: ['POST'])]
    public function update(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $dateParam = $data['date'] ?? null;

        try {
            $date = null;
            if ($dateParam) {
                $date = DateTime::createFromFormat('Y-m-d', $dateParam);
                if ($date === false) {
                    return $this->json([
                        'error' => 'Invalid date format. Use Y-m-d format'
                    ], Response::HTTP_BAD_REQUEST);
                }
            }

            $updatedCount = $this->currencyApiService->updateExchangeRates($date);
            
            return $this->json([
                'success' => true,
                'updatedCount' => $updatedCount,
                'message' => "Successfully updated $updatedCount exchange rates"
            ]);
        } catch (GuzzleException $e) {
            return $this->json([
                'error' => 'Failed to fetch exchange rates from API: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (Exception $e) {
            return $this->json([
                'error' => 'Failed to update exchange rates: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
