<?php

declare(strict_types=1);

namespace App\Application\ExchangeRate\ImportRates;

use App\Domain\Currency\Repository\ExchangeRateRepositoryInterface;
use App\Domain\Currency\Service\ExchangeRatesFetcherInterface;

/**
 * Handler для импорта курсов из ECB.
 */
final readonly class ImportRatesHandler
{
    public function __construct(
        private ExchangeRatesFetcherInterface $ecbFetcher,
        private ExchangeRateRepositoryInterface $repository,
    ) {
    }

    /**
     * @param callable(int $current, int $total): void|null $onProgress
     */
    public function handle(ImportRatesCommand $command, ?callable $onProgress = null): ImportRatesResult
    {
        $added = 0;
        $updated = 0;
        $errors = [];

        try {
            $data = $this->ecbFetcher->fetch($command->date);
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();

            return ImportRatesResult::create(0, 0, $errors);
        }

        $rateDate = $data['date'];
        $items = $data['items'];
        $total = count($items);

        if ($command->dryRun) {
            if (null !== $onProgress) {
                $onProgress($total, $total);
            }

            return ImportRatesResult::create($total, 0);
        }

        // Преобразуем items в массив для передачи в репозиторий
        $itemsArray = array_map(
            static fn ($item) => [
                'currency' => $item->currency,
                'rate' => $item->rate,
            ],
            $items
        );

        try {
            $result = $this->repository->importRates($rateDate, $itemsArray, $onProgress);
            $added = $result['added'];
            $updated = $result['updated'];
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }

        return ImportRatesResult::create($added, $updated, $errors);
    }
}
