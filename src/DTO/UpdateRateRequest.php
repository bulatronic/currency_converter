<?php

namespace App\DTO;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final class UpdateRateRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите значение курса (rate).')]
        #[Assert\Type(type: 'float', message: 'Курс должен быть числом.')]
        #[Assert\Positive(message: 'Курс должен быть положительным числом.')]
        #[OA\Property(description: 'Новое значение курса', type: 'number', format: 'float', example: 1.234)]
        public float $rate,
    ) {
    }
}
