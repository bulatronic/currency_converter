<?php

declare(strict_types=1);

namespace App\Application\Conversion\ConvertCurrency;

use App\Domain\Currency\ValueObject\CurrencyCode;

/**
 * Command для конвертации валют.
 * Immutable DTO, описывает намерение пользователя.
 */
final readonly class ConvertCurrencyCommand
{
    private function __construct(
        public CurrencyCode $from,
        public CurrencyCode $to,
        public float $amount,
        public \DateTimeImmutable $date,
    ) {
    }

    public static function create(
        string $from,
        string $to,
        float $amount,
        ?\DateTimeImmutable $date = null,
    ): self {
        return new self(
            CurrencyCode::fromString($from),
            CurrencyCode::fromString($to),
            $amount,
            $date ?? new \DateTimeImmutable()
        );
    }
}
