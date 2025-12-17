<?php

namespace App\Controller\Admin;

use App\DTO\Currency\CurrencyCreateDTO;
use App\DTO\Currency\CurrencyUpdateDTO;
use App\Exception\CurrencyAlreadyExistsException;
use App\Exception\CurrencyNotFoundException;
use App\Service\Currency\CurrencyService;
use App\Service\CurrencyApiService;
use App\Trait\ValidationTrait;
use Exception;
use GuzzleHttp\Exception\GuzzleException;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin/currencies', name: 'admin_currencies_')]
class CurrencyAdminController extends AbstractController
{
    use ValidationTrait;

    public function __construct(
        private readonly CurrencyService    $currencyService,
        private readonly CurrencyApiService $currencyApiService,
        private readonly ValidatorInterface $validator
    )
    {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $collection = $this->currencyService->getAllCurrencies();
        return $this->json($collection->toResponseArray());
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $dto = new CurrencyCreateDTO($data);

        // Валидация DTO
        $errorMessages = $this->validateDTO($dto, $this->validator);
        if ($errorMessages !== null) {
            return $this->json([
                'error' => 'Validation failed',
                'details' => $errorMessages
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $responseDTO = $this->currencyService->createCurrency($dto);
            return $this->json($responseDTO->toArray(), Response::HTTP_CREATED);
        } catch (CurrencyAlreadyExistsException|InvalidArgumentException $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $dto = new CurrencyUpdateDTO($data);

        // Валидация DTO
        $errorMessages = $this->validateDTO($dto, $this->validator);
        if ($errorMessages !== null) {
            return $this->json([
                'error' => 'Validation failed',
                'details' => $errorMessages
            ], Response::HTTP_BAD_REQUEST);
        }

        if (!$dto->hasUpdates()) {
            return $this->json([
                'error' => 'No fields to update'
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $responseDTO = $this->currencyService->updateCurrency($id, $dto);
            return $this->json($responseDTO->toArray());
        } catch (CurrencyNotFoundException $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        } catch (InvalidArgumentException $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        try {
            $this->currencyService->deleteCurrency($id);
            return $this->json(['success' => true]);
        } catch (CurrencyNotFoundException $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }

    #[Route('/search', name: 'search', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        $query = $request->query->get('q', '');
        $limit = (int)$request->query->get('limit', 20);

        try {
            $results = $this->currencyApiService->searchCurrencies($query, $limit);
            return $this->json([
                'success' => true,
                'results' => $results,
                'count' => count($results),
                'query' => $query, // Для отладки
            ]);
        } catch (GuzzleException $e) {
            return $this->json([
                'success' => false,
                'error' => 'Failed to search currencies: ' . $e->getMessage(),
                'query' => $query,
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Failed to search currencies: ' . $e->getMessage(),
                'query' => $query,
                'type' => get_class($e),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
