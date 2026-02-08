<?php

namespace App\Controller;

use App\DTO\RateItemResponse;
use App\DTO\UpdateRateRequest;
use App\Entity\ExchangeRate;
use App\Repository\ExchangeRateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/rates')]
#[OA\Tag(name: 'Котировки', description: 'CRUD котировок валют ECB')]
class RateController extends AbstractController
{
    public function __construct(
        private readonly ExchangeRateRepository $repository,
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'api_rates_list', methods: ['GET'])]
    #[OA\Get(
        path: '/api/rates',
        description: 'Возвращает массив котировок с опциональной фильтрацией по дате и валюте.',
        summary: 'Список котировок',
        tags: ['Котировки'],
        parameters: [
            new OA\QueryParameter(name: 'date', description: 'Дата котировок (Y-m-d)', required: false, example: '2024-01-15'),
            new OA\QueryParameter(name: 'currency', description: 'Код валюты (3 символа)', required: false, example: 'USD'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Массив котировок', content: new OA\JsonContent(
                type: 'array',
                items: new OA\Items(ref: new Model(type: RateItemResponse::class))
            )),
            new OA\Response(response: 400, description: 'Неверный формат даты', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'error', type: 'string', example: 'Неверный формат даты (ожидается Y-m-d)'),
            ], type: 'object')),
        ]
    )]
    public function list(Request $request): JsonResponse
    {
        $dateParam = $request->query->get('date');
        $currency = $request->query->get('currency');
        $date = null;
        if (null !== $dateParam && '' !== $dateParam) {
            $date = \DateTimeImmutable::createFromFormat('Y-m-d', $dateParam);
            if (false === $date) {
                return new JsonResponse(['error' => 'Неверный формат даты (ожидается Y-m-d)'], Response::HTTP_BAD_REQUEST);
            }
        }
        $list = $this->repository->findByFilters($date, $currency);
        $data = array_map(static fn (ExchangeRate $e) => RateItemResponse::fromEntity($e)->toArray(), $list);

        return new JsonResponse($data);
    }

    #[Route('/{id}', name: 'api_rates_get', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Get(
        path: '/api/rates/{id}',
        description: 'Возвращает котировку по идентификатору.',
        summary: 'Одна котировка',
        tags: ['Котировки'],
        parameters: [new OA\PathParameter(name: 'id', description: 'Идентификатор котировки', required: true, example: 1)],
        responses: [
            new OA\Response(response: 200, description: 'Котировка', content: new Model(type: RateItemResponse::class)),
            new OA\Response(response: 404, description: 'Котировка не найдена', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'error', type: 'string', example: 'Котировка не найдена'),
            ], type: 'object')),
        ]
    )]
    public function get(int $id): JsonResponse
    {
        $entity = $this->repository->find($id);
        if (null === $entity) {
            return new JsonResponse(['error' => 'Котировка не найдена'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse(RateItemResponse::fromEntity($entity)->toArray());
    }

    #[Route('/{id}', name: 'api_rates_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[OA\Put(
        path: '/api/rates/{id}',
        description: 'Обновляет курс (rate) котировки по идентификатору.',
        summary: 'Редактирование котировки',
        requestBody: new OA\RequestBody(
            required: true,
            content: new Model(type: UpdateRateRequest::class)
        ),
        tags: ['Котировки'],
        parameters: [new OA\PathParameter(name: 'id', description: 'Идентификатор котировки', required: true, example: 1)],
        responses: [
            new OA\Response(response: 200, description: 'Обновлённая котировка', content: new Model(type: RateItemResponse::class)),
            new OA\Response(response: 400, description: 'Ошибка валидации', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Validation Failed'),
                new OA\Property(property: 'errors', type: 'array', items: new OA\Items(properties: [
                    new OA\Property(property: 'field', type: 'string'),
                    new OA\Property(property: 'message', type: 'string'),
                ], type: 'object')),
            ], type: 'object')),
            new OA\Response(response: 404, description: 'Котировка не найдена', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'error', type: 'string', example: 'Котировка не найдена'),
            ], type: 'object')),
        ]
    )]
    public function update(int $id, #[MapRequestPayload] UpdateRateRequest $body): JsonResponse
    {
        $entity = $this->repository->find($id);
        if (null === $entity) {
            return new JsonResponse(['error' => 'Котировка не найдена'], Response::HTTP_NOT_FOUND);
        }

        $errors = $this->validator->validate($body);
        if ($errors->count() > 0) {
            $items = [];
            foreach ($errors as $e) {
                $items[] = ['field' => $e->getPropertyPath(), 'message' => $e->getMessage()];
            }

            return new JsonResponse(
                ['message' => 'Validation Failed', 'errors' => $items],
                Response::HTTP_BAD_REQUEST
            );
        }

        $entity->setRate((string) $body->rate);
        $entity->setUpdatedAt(new \DateTimeImmutable());
        $this->em->flush();

        return new JsonResponse(RateItemResponse::fromEntity($entity)->toArray());
    }

    #[Route('/{id}', name: 'api_rates_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[OA\Delete(
        path: '/api/rates/{id}',
        description: 'Удаляет котировку по идентификатору.',
        summary: 'Удаление котировки',
        tags: ['Котировки'],
        parameters: [new OA\PathParameter(name: 'id', description: 'Идентификатор котировки', required: true, example: 1)],
        responses: [
            new OA\Response(response: 204, description: 'Котировка удалена'),
            new OA\Response(response: 404, description: 'Котировка не найдена', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'error', type: 'string', example: 'Котировка не найдена'),
            ], type: 'object')),
        ]
    )]
    public function delete(int $id): JsonResponse
    {
        $entity = $this->repository->find($id);
        if (null === $entity) {
            return new JsonResponse(['error' => 'Котировка не найдена'], Response::HTTP_NOT_FOUND);
        }
        $this->em->remove($entity);
        $this->em->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
