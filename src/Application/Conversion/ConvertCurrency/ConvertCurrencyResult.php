<?php

declare(strict_types=1);

namespace App\Application\Conversion\ConvertCurrency;

use App\Domain\Currency\ValueObject\Money;

/**
 * Результат конвертации валют.
 */
final readonly class ConvertCurrencyResult
{
    private function __construct(
        public Money $originalAmount,
        public Money $convertedAmount,
        public float $rate,
        public bool $usedCrossRate,
    ) {
    }

    public static function fromMoney(
        Money $original,
        Money $converted,
        float $rate,
        bool $usedCrossRate = false,
    ): self {
        return new self($original, $converted, $rate, $usedCrossRate);
    }

    /**
     * Для HTTP API response.
     */
    public function toArray(): array
    {
        return [
            'from' => $this->originalAmount->currency()->toString(),
            'to' => $this->convertedAmount->currency()->toString(),
            'amount' => $this->originalAmount->amount(),
            'result' => $this->convertedAmount->amount(),
            'rate' => $this->rate,
            'used_cross_rate' => $this->usedCrossRate,
        ];
    }
}
