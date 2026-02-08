<?php

declare(strict_types=1);

namespace App\UserInterface\Http\Controller;

use App\Application\ExchangeRate\DeleteRate\DeleteRateCommand;
use App\Application\ExchangeRate\DeleteRate\DeleteRateHandler;
use App\Application\ExchangeRate\ListRates\ListRatesHandler;
use App\Application\ExchangeRate\ListRates\ListRatesQuery;
use App\Application\ExchangeRate\UpdateRate\UpdateRateCommand;
use App\Application\ExchangeRate\UpdateRate\UpdateRateHandler;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/rates')]
#[OA\Tag(name: 'Котировки')]
class RateController extends AbstractController
{
    public function __construct(
        private readonly ListRatesHandler $listHandler,
        private readonly UpdateRateHandler $updateHandler,
        private readonly DeleteRateHandler $deleteHandler,
    ) {
    }

    #[Route('', name: 'api_rates_list', methods: ['GET'])]
    #[OA\Get(
        path: '/api/rates',
        summary: 'Список котировок',
        tags: ['Котировки'],
        parameters: [
            new OA\Parameter(name: 'date', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: '2024-01-15')),
            new OA\Parameter(name: 'currency', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: 'USD')),
        ]
    )]
    public function list(Request $request): JsonResponse
    {
        try {
            $query = ListRatesQuery::fromRequest(
                $request->query->get('date'),
                $request->query->get('currency')
            );

            $result = $this->listHandler->handle($query);

            return $this->json($result);
        } catch (\InvalidArgumentException $e) {
            return $this->json(
                ['error' => $e->getMessage()],
                Response::HTTP_BAD_REQUEST
            );
        }
    }

    #[Route('/{id}', name: 'api_rates_update', methods: ['PUT', 'PATCH'])]
    #[OA\Put(
        path: '/api/rates/{id}',
        summary: 'Обновить котировку',
        tags: ['Котировки']
    )]
    public function update(int $id, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $newRate = $data['rate'] ?? null;

        if (!is_numeric($newRate)) {
            return $this->json(
                ['error' => 'Field "rate" is required and must be numeric'],
                Response::HTTP_BAD_REQUEST
            );
        }

        try {
            $command = UpdateRateCommand::create($id, (float) $newRate);
            $this->updateHandler->handle($command);

            return $this->json(['message' => 'Rate updated successfully']);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'api_rates_delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: '/api/rates/{id}',
        summary: 'Удалить котировку',
        tags: ['Котировки']
    )]
    public function delete(int $id): JsonResponse
    {
        try {
            $command = DeleteRateCommand::create($id);
            $this->deleteHandler->handle($command);

            return $this->json(['message' => 'Rate deleted successfully']);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }
}
