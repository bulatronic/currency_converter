<?php

namespace App\Service;

use App\Repository\ExchangeRateRepository;

/**
 * Конвертация валют через EUR (все курсы ECB — к EUR).
 * USD → GBP = amount * (1/rate_USD) * rate_GBP.
 */
final readonly class CurrencyConversionService
{
    public function __construct(
        private ExchangeRateRepository $repository,
    ) {
    }

    /**
     * Конвертирует amount из валюты from в валюту to на указанную дату.
     *
     * @return array{amount: float, from: string, to: string, result: float, rate: float}
     *
     * @throws \RuntimeException если нет котировок для пары/даты
     */
    public function convert(string $from, string $to, float $amount, \DateTimeInterface $date): array
    {
        $from = strtoupper($from);
        $to = strtoupper($to);

        if ($from === $to) {
            return [
                'amount' => $amount,
                'from' => $from,
                'to' => $to,
                'result' => $amount,
                'rate' => 1.0,
            ];
        }

        $rateFrom = $this->getRateToEur($from, $date);
        $rateTo = $this->getRateToEur($to, $date);

        $amountInEur = $amount * $rateFrom;
        $result = $amountInEur * (1 / $rateTo);
        $rate = $rateFrom / $rateTo;

        return [
            'amount' => $amount,
            'from' => $from,
            'to' => $to,
            'result' => round($result, 6),
            'rate' => round($rate, 6),
        ];
    }

    /**
     * Курс валюты к EUR (сколько EUR за 1 единицу валюты).
     * EUR → 1.0; USD → 1/rate_usd (rate_usd = сколько USD за 1 EUR).
     */
    private function getRateToEur(string $currency, \DateTimeInterface $date): float
    {
        if ('EUR' === $currency) {
            return 1.0;
        }
        $entity = $this->repository->findByCurrencyAndDate($currency, $date);
        if (null === $entity || null === $entity->getRate()) {
            throw new \RuntimeException(sprintf('Нет котировки для валюты %s на дату %s.', $currency, $date->format('Y-m-d')));
        }

        return 1.0 / (float) $entity->getRate();
    }
}
