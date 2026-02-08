<?php

declare(strict_types=1);

namespace App\Domain\Currency\ValueObject;

/**
 * Value Object для курса обмена.
 */
final readonly class ExchangeRate
{
    private function __construct(
        private CurrencyCode $baseCurrency,
        private CurrencyCode $quoteCurrency,
        private float $rate,
        private \DateTimeImmutable $date,
    ) {
    }

    public static function create(
        CurrencyCode $baseCurrency,
        CurrencyCode $quoteCurrency,
        float $rate,
        \DateTimeImmutable $date,
    ): self {
        if ($rate <= 0) {
            throw new \InvalidArgumentException('Exchange rate must be positive');
        }

        return new self($baseCurrency, $quoteCurrency, $rate, $date);
    }

    public function baseCurrency(): CurrencyCode
    {
        return $this->baseCurrency;
    }

    public function quoteCurrency(): CurrencyCode
    {
        return $this->quoteCurrency;
    }

    public function rate(): float
    {
        return $this->rate;
    }

    public function date(): \DateTimeImmutable
    {
        return $this->date;
    }

    /**
     * Инвертирует курс (EUR/USD -> USD/EUR).
     */
    public function invert(): self
    {
        return new self(
            $this->quoteCurrency,
            $this->baseCurrency,
            1 / $this->rate,
            $this->date
        );
    }

    /**
     * Применяет курс к деньгам.
     */
    public function convert(Money $money): Money
    {
        if (!$money->currency()->equals($this->baseCurrency)) {
            throw new \InvalidArgumentException(sprintf('Cannot convert %s using %s/%s rate', $money->currency(), $this->baseCurrency, $this->quoteCurrency));
        }

        return Money::of(
            round($money->amount() * $this->rate, 2),
            $this->quoteCurrency
        );
    }
}
