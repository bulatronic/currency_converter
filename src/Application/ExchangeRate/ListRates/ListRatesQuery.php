<?php

declare(strict_types=1);

namespace App\Application\ExchangeRate\ListRates;

use App\Domain\Currency\ValueObject\CurrencyCode;

/**
 * Query для получения списка курсов.
 */
final readonly class ListRatesQuery
{
    private function __construct(
        public ?\DateTimeImmutable $date,
        public ?CurrencyCode $currency,
    ) {
    }

    public static function create(
        ?\DateTimeImmutable $date = null,
        ?string $currency = null,
    ): self {
        $currencyCode = null !== $currency ? CurrencyCode::fromString($currency) : null;

        return new self($date, $currencyCode);
    }

    public static function fromRequest(?string $date, ?string $currency): self
    {
        $dateObj = null;
        if (null !== $date && '' !== $date) {
            $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
            if (false === $parsed) {
                throw new \InvalidArgumentException('Invalid date format. Expected Y-m-d');
            }
            $dateObj = $parsed;
        }

        return self::create($dateObj, $currency);
    }
}
