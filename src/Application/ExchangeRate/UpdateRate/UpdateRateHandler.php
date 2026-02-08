<?php

declare(strict_types=1);

namespace App\Application\ExchangeRate\UpdateRate;

use App\Domain\Currency\Repository\ExchangeRateRepositoryInterface;

/**
 * Handler для обновления курса.
 */
final readonly class UpdateRateHandler
{
    public function __construct(
        private ExchangeRateRepositoryInterface $repository,
    ) {
    }

    public function handle(UpdateRateCommand $command): void
    {
        $entity = $this->repository->find($command->id);

        if (null === $entity) {
            throw new \RuntimeException(sprintf('Rate with id %d not found', $command->id));
        }

        // Обновляем Entity (Infrastructure layer)
        $entity->setRate((string) $command->newRate);
        $entity->setUpdatedAt(new \DateTimeImmutable());

        $this->repository->flush();
    }
}
