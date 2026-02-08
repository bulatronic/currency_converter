<?php

declare(strict_types=1);

namespace App\Application\ExchangeRate\UpdateRate;

/**
 * Command для обновления курса.
 */
final readonly class UpdateRateCommand
{
    private function __construct(
        public int $id,
        public float $newRate,
    ) {
    }

    public static function create(int $id, float $newRate): self
    {
        if ($newRate <= 0) {
            throw new \InvalidArgumentException('Rate must be positive');
        }

        return new self($id, $newRate);
    }
}
