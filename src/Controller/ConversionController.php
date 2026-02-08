<?php

namespace App\Controller;

use App\DTO\ConversionRequest;
use App\DTO\ConversionResponse;
use App\Service\CurrencyConversionService;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api')]
#[OA\Tag(name: 'Конвертация', description: 'Конвертация валют через котировки ECB (кросс-курс через EUR)')]
class ConversionController extends AbstractController
{
    public function __construct(
        private readonly CurrencyConversionService $conversionService,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('/convert', name: 'api_convert', methods: ['POST'])]
    #[OA\Post(
        path: '/api/convert',
        description: 'Конвертирует сумму из одной валюты в другую на указанную дату.
        Используются котировки ECB (курсы к EUR). При отсутствии прямой пары конвертация выполняется через EUR.',
        summary: 'Конвертация валют',
        requestBody: new OA\RequestBody(
            required: true,
            content: new Model(type: ConversionRequest::class)
        ),
        tags: ['Конвертация'],
        responses: [
            new OA\Response(response: 200, description: 'Результат конвертации', content: new Model(type: ConversionResponse::class)),
            new OA\Response(response: 400, description: 'Ошибка валидации (неверные from, to, amount или date)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Validation Failed'),
                    new OA\Property(property: 'errors', type: 'array', items: new OA\Items(properties: [
                        new OA\Property(property: 'field', type: 'string', example: 'from'),
                        new OA\Property(property: 'message', type: 'string', example: 'Код валюты должен содержать 3 символа.'),
                    ], type: 'object')),
                ],
                type: 'object'
            )),
            new OA\Response(response: 422, description: 'Нет котировок для пары/даты', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'error', type: 'string', example: 'Нет котировки для валюты XXX на дату YYYY-MM-DD.'),
            ], type: 'object')),
        ]
    )]
    public function convert(#[MapRequestPayload] ConversionRequest $request): JsonResponse
    {
        $errors = $this->validator->validate($request);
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

        $date = new \DateTimeImmutable();
        if (null !== $request->date && '' !== $request->date) {
            $date = \DateTimeImmutable::createFromFormat('Y-m-d', $request->date);
            if (false === $date) {
                return new JsonResponse(
                    ['message' => 'Validation Failed', 'errors' => [['field' => 'date', 'message' => 'Дата должна быть в формате Y-m-d.']]],
                    Response::HTTP_BAD_REQUEST
                );
            }
        }

        try {
            $result = $this->conversionService->convert(
                $request->from,
                $request->to,
                (float) $request->amount,
                $date
            );
        } catch (\RuntimeException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $response = new ConversionResponse(
            $result['amount'],
            $result['from'],
            $result['to'],
            $result['result'],
            $result['rate'],
        );

        return new JsonResponse($response->toArray());
    }
}
