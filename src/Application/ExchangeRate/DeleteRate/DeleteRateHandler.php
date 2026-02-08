<?php

declare(strict_types=1);

namespace App\Application\ExchangeRate\DeleteRate;

use App\Domain\Currency\Repository\ExchangeRateRepositoryInterface;

/**
 * Handler для удаления курса.
 */
final readonly class DeleteRateHandler
{
    public function __construct(
        private ExchangeRateRepositoryInterface $repository,
    ) {
    }

    public function handle(DeleteRateCommand $command): void
    {
        $entity = $this->repository->find($command->id);

        if (null === $entity) {
            throw new \RuntimeException(sprintf('Rate with id %d not found', $command->id));
        }

        $this->repository->delete($command->id);
    }
}
