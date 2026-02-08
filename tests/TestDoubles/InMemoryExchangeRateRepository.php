<?php

declare(strict_types=1);

namespace App\Tests\TestDoubles;

use App\Domain\Currency\Repository\ExchangeRateRepositoryInterface;
use App\Domain\Currency\ValueObject\CurrencyCode;
use App\Domain\Currency\ValueObject\ExchangeRate;

/**
 * In-memory реализация репозитория для тестов.
 */
final class InMemoryExchangeRateRepository implements ExchangeRateRepositoryInterface
{
    /** @var array<string, ExchangeRate> key = "base_quote_date" */
    private array $rates = [];

    /** @var array<int, object> Entity store for find() - not used in Domain */
    private array $entities = [];

    private int $nextId = 1;

    public function save(ExchangeRate $rate): void
    {
        $this->addRate($rate);
    }

    private function addRate(ExchangeRate $rate): void
    {
        $key = $this->makeKey($rate->baseCurrency(), $rate->quoteCurrency(), $rate->date());
        $this->rates[$key] = $rate;

        // Also add inverted for ECB-style (EUR/XXX)
        $inverted = $rate->invert();
        $invertedKey = $this->makeKey($inverted->baseCurrency(), $inverted->quoteCurrency(), $inverted->date());
        $this->rates[$invertedKey] = $inverted;
    }

    public function findRate(
        CurrencyCode $baseCurrency,
        CurrencyCode $quoteCurrency,
        \DateTimeInterface $date,
    ): ?ExchangeRate {
        $key = $this->makeKey($baseCurrency, $quoteCurrency, $date);

        return $this->rates[$key] ?? null;
    }

    public function findRatesByCurrency(CurrencyCode $currency, \DateTimeInterface $date): array
    {
        $result = [];
        foreach ($this->rates as $rate) {
            if ($rate->baseCurrency()->equals($currency) && $rate->date()->format('Y-m-d') === $date->format('Y-m-d')) {
                $result[] = $rate;
            }
        }

        return $result;
    }

    public function delete(int $id): void
    {
        unset($this->entities[$id]);
    }

    public function findByFilters(?\DateTimeInterface $date = null, ?CurrencyCode $currency = null): array
    {
        $result = array_values($this->rates);
        if (null !== $date) {
            $result = array_filter($result, fn ($r) => $r->date()->format('Y-m-d') === $date->format('Y-m-d'));
        }
        if (null !== $currency) {
            $result = array_filter($result, fn ($r) => $r->baseCurrency()->equals($currency) || $r->quoteCurrency()->equals($currency));
        }

        return array_values($result);
    }

    public function find(int $id): ?object
    {
        return $this->entities[$id] ?? null;
    }

    public function flush(): void
    {
        // No-op for in-memory
    }

    public function importRates(\DateTimeImmutable $date, array $items, ?callable $onProgress = null): array
    {
        $added = 0;
        $updated = 0;
        $eur = CurrencyCode::fromString('EUR');
        $total = count($items);
        $current = 0;

        $hasEur = false;
        foreach ($items as $item) {
            $itemArray = is_object($item) ? ['currency' => $item->currency, 'rate' => $item->rate] : $item;
            if (($itemArray['currency'] ?? '') === 'EUR') {
                $hasEur = true;
            }
            $quote = CurrencyCode::fromString($itemArray['currency']);
            $rate = ExchangeRate::create($eur, $quote, (float) $itemArray['rate'], $date);
            $key = $this->makeKey($eur, $quote, $date);
            if (!isset($this->rates[$key])) {
                ++$added;
            } else {
                ++$updated;
            }
            $this->rates[$key] = $rate;
            $inverted = $rate->invert();
            $this->rates[$this->makeKey($inverted->baseCurrency(), $inverted->quoteCurrency(), $date)] = $inverted;
            ++$current;
            if (null !== $onProgress) {
                $onProgress($current, $total);
            }
        }
        if (!$hasEur) {
            $eurRate = ExchangeRate::create($eur, $eur, 1.0, $date);
            $this->rates[$this->makeKey($eur, $eur, $date)] = $eurRate;
            ++$added;
        }

        return ['added' => $added, 'updated' => $updated];
    }

    private function makeKey(CurrencyCode $base, CurrencyCode $quote, \DateTimeInterface $date): string
    {
        return sprintf('%s_%s_%s', $base->toString(), $quote->toString(), $date->format('Y-m-d'));
    }
}
