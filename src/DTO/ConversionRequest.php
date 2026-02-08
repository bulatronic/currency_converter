<?php

namespace App\DTO;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final class ConversionRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите код валюты источника (from).')]
        #[Assert\Length(exactly: 3, exactMessage: 'Код валюты должен содержать 3 символа.')]
        #[Assert\Regex(pattern: '/^[A-Z]{3}$/i', message: 'Код валюты должен быть 3 латинские буквы (например, USD).')]
        #[OA\Property(description: 'Код валюты источника (3 символа)', type: 'string', example: 'USD')]
        public string $from,

        #[Assert\NotBlank(message: 'Укажите код валюты назначения (to).')]
        #[Assert\Length(exactly: 3, exactMessage: 'Код валюты должен содержать 3 символа.')]
        #[Assert\Regex(pattern: '/^[A-Z]{3}$/i', message: 'Код валюты должен быть 3 латинские буквы (например, GBP).')]
        #[OA\Property(description: 'Код валюты назначения (3 символа)', type: 'string', example: 'GBP')]
        public string $to,

        #[Assert\NotBlank(message: 'Укажите сумму (amount).')]
        #[Assert\Type(type: 'numeric', message: 'Сумма должна быть числом.')]
        #[Assert\PositiveOrZero(message: 'Сумма не должна быть отрицательной.')]
        #[OA\Property(description: 'Сумма для конвертации', type: 'number', format: 'float', example: 100)]
        public float|int $amount,

        #[Assert\Regex(pattern: '/^\d{4}-\d{2}-\d{2}$/', message: 'Дата должна быть в формате Y-m-d (например, 2024-01-15).')]
        #[OA\Property(description: 'Дата котировок (Y-m-d). По умолчанию — текущая дата', type: 'string', format: 'date', example: '2024-01-15', nullable: true)]
        public ?string $date = null,
    ) {
    }
}
