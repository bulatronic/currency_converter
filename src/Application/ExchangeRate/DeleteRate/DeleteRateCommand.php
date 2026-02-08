<?php

declare(strict_types=1);

namespace App\Application\ExchangeRate\DeleteRate;

/**
 * Command для удаления курса.
 */
final readonly class DeleteRateCommand
{
    private function __construct(
        public int $id,
    ) {
    }

    public static function create(int $id): self
    {
        if ($id <= 0) {
            throw new \InvalidArgumentException('ID must be positive');
        }

        return new self($id);
    }
}
