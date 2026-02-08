<?php

namespace App\DTO;

use App\Entity\ExchangeRate;
use OpenApi\Attributes as OA;

final readonly class RateItemResponse
{
    public function __construct(
        #[OA\Property(type: 'integer', example: 1)]
        public int $id,
        #[OA\Property(type: 'string', example: 'USD')]
        public string $currency,
        #[OA\Property(type: 'number', format: 'float', example: 1.184)]
        public float $rate,
        #[OA\Property(type: 'string', format: 'date', example: '2024-01-15')]
        public string $date,
        #[OA\Property(type: 'string', format: 'date-time', example: '2024-01-15T12:00:00+00:00')]
        public string $updatedAt,
    ) {
    }

    public static function fromEntity(ExchangeRate $e): self
    {
        return new self(
            (int) $e->getId(),
            (string) $e->getCurrency(),
            null !== $e->getRate() ? (float) $e->getRate() : 0.0,
            $e->getDate()?->format('Y-m-d') ?? '',
            $e->getUpdatedAt()?->format(\DateTimeInterface::ATOM) ?? '',
        );
    }

    /** @return array{id: int, currency: string, rate: float, date: string, updatedAt: string} */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'currency' => $this->currency,
            'rate' => $this->rate,
            'date' => $this->date,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
