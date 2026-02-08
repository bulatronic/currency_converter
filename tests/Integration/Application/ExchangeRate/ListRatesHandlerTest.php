<?php

declare(strict_types=1);

namespace App\Tests\Integration\Application\ExchangeRate;

use App\Application\ExchangeRate\ListRates\ListRatesHandler;
use App\Application\ExchangeRate\ListRates\ListRatesQuery;
use App\Domain\Currency\ValueObject\CurrencyCode;
use App\Domain\Currency\ValueObject\ExchangeRate;
use App\Tests\TestDoubles\InMemoryExchangeRateRepository;
use PHPUnit\Framework\TestCase;

final class ListRatesHandlerTest extends TestCase
{
    private InMemoryExchangeRateRepository $repository;

    private ListRatesHandler $handler;

    private \DateTimeImmutable $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new InMemoryExchangeRateRepository();
        $this->handler = new ListRatesHandler($this->repository);
        $this->date = new \DateTimeImmutable('2024-01-15');

        $eur = CurrencyCode::fromString('EUR');
        $usd = CurrencyCode::fromString('USD');
        $gbp = CurrencyCode::fromString('GBP');
        $this->repository->save(ExchangeRate::create($eur, $usd, 1.18, $this->date));
        $this->repository->save(ExchangeRate::create($eur, $gbp, 0.86, $this->date));
    }

    public function testHandleReturnsAllRatesWhenNoFilter(): void
    {
        $query = ListRatesQuery::create($this->date, null);
        $result = $this->handler->handle($query);

        self::assertIsArray($result);
        self::assertGreaterThanOrEqual(2, count($result));
        $first = $result[0];
        self::assertArrayHasKey('base_currency', $first);
        self::assertArrayHasKey('quote_currency', $first);
        self::assertArrayHasKey('rate', $first);
        self::assertArrayHasKey('date', $first);
    }

    public function testHandleFiltersByCurrency(): void
    {
        $query = ListRatesQuery::create($this->date, 'USD');
        $result = $this->handler->handle($query);

        self::assertIsArray($result);
        foreach ($result as $item) {
            self::assertTrue(
                'USD' === $item['base_currency'] || 'USD' === $item['quote_currency'],
                'Rate should contain USD'
            );
        }
    }
}
