<?php

declare(strict_types=1);

namespace App\Domain\Currency\ValueObject;

/**
 * Value Object для денежной суммы.
 */
final readonly class Money
{
    private function __construct(
        private float $amount,
        private CurrencyCode $currency,
    ) {
    }

    public static function of(float $amount, CurrencyCode $currency): self
    {
        if ($amount < 0) {
            throw new \InvalidArgumentException('Amount cannot be negative');
        }

        return new self($amount, $currency);
    }

    public function amount(): float
    {
        return $this->amount;
    }

    public function currency(): CurrencyCode
    {
        return $this->currency;
    }

    public function multiply(float $rate): self
    {
        return new self(
            round($this->amount * $rate, 2),
            $this->currency
        );
    }

    public function withCurrency(CurrencyCode $newCurrency): self
    {
        return new self($this->amount, $newCurrency);
    }
}
