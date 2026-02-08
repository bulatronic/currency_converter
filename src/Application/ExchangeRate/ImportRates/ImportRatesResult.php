<?php

declare(strict_types=1);

namespace App\Application\ExchangeRate\ImportRates;

/**
 * Результат импорта курсов.
 */
final readonly class ImportRatesResult
{
    /**
     * @param list<string> $errors
     */
    private function __construct(
        public int $added,
        public int $updated,
        public array $errors,
    ) {
    }

    /**
     * @param list<string> $errors
     */
    public static function create(int $added, int $updated, array $errors = []): self
    {
        return new self($added, $updated, $errors);
    }

    public function toArray(): array
    {
        return [
            'added' => $this->added,
            'updated' => $this->updated,
            'errors' => $this->errors,
        ];
    }

    public function hasErrors(): bool
    {
        return count($this->errors) > 0;
    }
}
