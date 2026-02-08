<?php

declare(strict_types=1);

namespace App\UserInterface\Http\Controller;

use App\Application\Conversion\ConvertCurrency\ConversionException;
use App\Application\Conversion\ConvertCurrency\ConvertCurrencyCommand;
use App\Application\Conversion\ConvertCurrency\ConvertCurrencyHandler;
use App\UserInterface\Http\Request\ConvertCurrencyRequest;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
#[OA\Tag(name: 'Конвертация')]
class ConversionController extends AbstractController
{
    public function __construct(
        private readonly ConvertCurrencyHandler $handler,
    ) {
    }

    #[Route('/convert', name: 'api_convert', methods: ['POST'])]
    #[OA\Post(
        path: '/api/convert',
        description: 'Конвертирует сумму из одной валюты в другую. При отсутствии прямой пары использует кросс-курс через EUR.',
        summary: 'Конвертация валют',
        tags: ['Конвертация'],
        responses: [
            new OA\Response(response: 200, description: 'Результат конвертации'),
            new OA\Response(response: 400, description: 'Ошибка валидации'),
            new OA\Response(response: 422, description: 'Нет котировок для пары/даты'),
        ]
    )]
    public function convert(
        #[MapRequestPayload] ConvertCurrencyRequest $request,
    ): JsonResponse {
        try {
            // Создаем Command из HTTP request
            $command = ConvertCurrencyCommand::create(
                $request->from,
                $request->to,
                $request->amount,
                $request->getDate()
            );

            // Делегируем бизнес-логику Handler'у
            $result = $this->handler->handle($command);

            // Возвращаем результат
            return $this->json($result->toArray());
        } catch (\InvalidArgumentException $e) {
            // Ошибки валидации VO (неверный формат валюты, отрицательная сумма)
            return $this->json(
                ['error' => $e->getMessage()],
                Response::HTTP_BAD_REQUEST
            );
        } catch (ConversionException $e) {
            // Бизнес-ошибки (нет котировок)
            return $this->json(
                ['error' => $e->getMessage()],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
