<?php

declare(strict_types=1);

namespace App\Application\ExchangeRate\ImportRates;

/**
 * Command для импорта курсов из ECB.
 */
final readonly class ImportRatesCommand
{
    private function __construct(
        public ?\DateTimeImmutable $date,
        public bool $dryRun,
    ) {
    }

    public static function create(
        ?\DateTimeImmutable $date = null,
        bool $dryRun = false,
    ): self {
        return new self($date, $dryRun);
    }
}
