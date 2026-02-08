<?php

namespace App\DTO;

use OpenApi\Attributes as OA;

final readonly class ConversionResponse
{
    public function __construct(
        #[OA\Property(description: 'Исходная сумма', type: 'number', format: 'float', example: 100)]
        public float $amount,
        #[OA\Property(type: 'string', example: 'USD')]
        public string $from,
        #[OA\Property(type: 'string', example: 'GBP')]
        public string $to,
        #[OA\Property(description: 'Сконвертированная сумма', type: 'number', format: 'float', example: 78.45)]
        public float $result,
        #[OA\Property(description: 'Курс конвертации (from → to)', type: 'number', format: 'float', example: 0.7845)]
        public float $rate,
    ) {
    }

    /** @return array{amount: float, from: string, to: string, result: float, rate: float} */
    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'from' => $this->from,
            'to' => $this->to,
            'result' => $this->result,
            'rate' => $this->rate,
        ];
    }
}
