<?php

namespace App\Trait;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Validator\ValidatorInterface;

trait ValidationTrait
{
    /**
     * Валидирует объект и возвращает JsonResponse с ошибками, если они есть
     * @param object $object Объект для валидации
     * @param ValidatorInterface $validator Валидатор
     * @return JsonResponse|null JsonResponse с ошибками или null, если ошибок нет
     */
    protected function validateAndGetErrors(object $object, ValidatorInterface $validator): ?JsonResponse
    {
        $errors = $validator->validate($object);
        
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getPropertyPath() . ': ' . $error->getMessage();
            }
            
            return new JsonResponse([
                'error' => 'Validation failed',
                'details' => $errorMessages
            ], Response::HTTP_BAD_REQUEST);
        }
        
        return null;
    }

    /**
     * Валидирует DTO и возвращает массив ошибок или null
     * @param object $dto DTO для валидации
     * @param ValidatorInterface $validator Валидатор
     * @return array|null Массив сообщений об ошибках или null, если ошибок нет
     */
    protected function validateDTO(object $dto, ValidatorInterface $validator): ?array
    {
        $errors = $validator->validate($dto);
        
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getPropertyPath() . ': ' . $error->getMessage();
            }
            return $errorMessages;
        }
        
        return null;
    }
}

