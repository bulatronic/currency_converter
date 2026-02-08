<?php

declare(strict_types=1);

namespace App\Application\ExchangeRate\ListRates;

use App\Domain\Currency\Repository\ExchangeRateRepositoryInterface;

/**
 * Handler для получения списка курсов.
 */
final readonly class ListRatesHandler
{
    public function __construct(
        private ExchangeRateRepositoryInterface $repository,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function handle(ListRatesQuery $query): array
    {
        $rates = $this->repository->findByFilters(
            $query->date,
            $query->currency
        );

        return array_map(
            static fn ($rate) => [
                'base_currency' => $rate->baseCurrency()->toString(),
                'quote_currency' => $rate->quoteCurrency()->toString(),
                'rate' => $rate->rate(),
                'date' => $rate->date()->format('Y-m-d'),
            ],
            $rates
        );
    }
}
