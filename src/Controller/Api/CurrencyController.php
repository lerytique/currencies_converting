<?php

namespace App\Controller\Api;

use App\Entity\Currency;
use App\Repository\CurrencyRepository;
use App\Service\CurrencyConverterService;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/currencies', name: 'api_currencies_')]
class CurrencyController extends AbstractController
{
    private CurrencyRepository $currencyRepository;
    private CurrencyConverterService $converterService;

    public function __construct(
        CurrencyRepository       $currencyRepository,
        CurrencyConverterService $converterService,
    )
    {
        $this->currencyRepository = $currencyRepository;
        $this->converterService = $converterService;
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $currencies = $this->currencyRepository->findActive();
        $data = array_map(function (Currency $currency) {
            return [
                'id' => $currency->getId(),
                'code' => $currency->getCode(),
                'name' => $currency->getName(),
                'symbol' => $currency->getSymbol(),
            ];
        }, $currencies);

        return $this->json($data);
    }

    #[Route('/convert', name: 'convert', methods: ['POST'])]
    public function convert(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $amount = $data['amount'] ?? null;
        $from = $data['from'] ?? null;
        $to = $data['to'] ?? null;

        if ($amount === null || $from === null || $to === null) {
            return $this->json([
                'error' => 'Missing required parameters: amount, from, to'
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $result = $this->converterService->convert($amount, $from, $to);
            return $this->json([
                'amount' => $amount,
                'from' => $from,
                'to' => $to,
                'result' => $result,
            ]);
        } catch (InvalidArgumentException $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }
}
