<?php

declare(strict_types=1);

namespace App\Tests\Integration\Application\Conversion;

use App\Application\Conversion\ConvertCurrency\ConversionException;
use App\Application\Conversion\ConvertCurrency\ConvertCurrencyCommand;
use App\Application\Conversion\ConvertCurrency\ConvertCurrencyHandler;
use App\Domain\Currency\Repository\ExchangeRateRepositoryInterface;
use App\Domain\Currency\Service\CrossRateResolver;
use App\Domain\Currency\ValueObject\CurrencyCode;
use App\Domain\Currency\ValueObject\ExchangeRate;
use App\Tests\TestDoubles\InMemoryExchangeRateRepository;
use PHPUnit\Framework\TestCase;

final class ConvertCurrencyHandlerTest extends TestCase
{
    private ExchangeRateRepositoryInterface $repository;

    private ConvertCurrencyHandler $handler;

    private \DateTimeImmutable $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new InMemoryExchangeRateRepository();
        $this->handler = new ConvertCurrencyHandler($this->repository, new CrossRateResolver());
        $this->date = new \DateTimeImmutable('2024-01-15');

        $this->seedRates();
    }

    private function seedRates(): void
    {
        $eur = CurrencyCode::fromString('EUR');
        $usd = CurrencyCode::fromString('USD');
        $gbp = CurrencyCode::fromString('GBP');

        // ECB format: EUR/XXX (1 EUR = X XXX)
        $this->repository->save(ExchangeRate::create($eur, $usd, 1.18, $this->date));
        $this->repository->save(ExchangeRate::create($eur, $gbp, 0.86, $this->date));
        $this->repository->save(ExchangeRate::create($eur, $eur, 1.0, $this->date));
    }

    public function testHandleSameCurrencyReturnsOneToOne(): void
    {
        $command = ConvertCurrencyCommand::create('USD', 'USD', 100.0, $this->date);
        $result = $this->handler->handle($command);

        self::assertSame(100.0, $result->convertedAmount->amount());
        self::assertSame('USD', $result->convertedAmount->currency()->toString());
        self::assertSame(1.0, $result->rate);
        self::assertFalse($result->usedCrossRate);
    }

    public function testHandleDirectRateConvertsCorrectly(): void
    {
        // EUR -> USD: 100 EUR * 1.18 = 118 USD
        $command = ConvertCurrencyCommand::create('EUR', 'USD', 100.0, $this->date);
        $result = $this->handler->handle($command);

        self::assertSame(118.0, $result->convertedAmount->amount());
        self::assertSame('USD', $result->convertedAmount->currency()->toString());
        self::assertSame(1.18, $result->rate);
        self::assertFalse($result->usedCrossRate);
    }

    public function testHandleCrossRateConvertsViaEur(): void
    {
        // USD -> GBP via EUR: 100 USD -> EUR -> GBP
        // 100 USD / 1.18 = 84.75 EUR, 84.75 * 0.86 = 72.89 GBP
        $command = ConvertCurrencyCommand::create('USD', 'GBP', 100.0, $this->date);
        $result = $this->handler->handle($command);

        self::assertSame('GBP', $result->convertedAmount->currency()->toString());
        self::assertTrue($result->usedCrossRate);
        self::assertEqualsWithDelta(72.89, $result->convertedAmount->amount(), 0.1);
    }

    public function testHandleThrowsWhenRateNotFound(): void
    {
        $command = ConvertCurrencyCommand::create('JPY', 'USD', 100.0, $this->date);

        $this->expectException(ConversionException::class);
        $this->expectExceptionMessage('Exchange rate not found');

        $this->handler->handle($command);
    }

    public function testHandleThrowsOnInvalidAmount(): void
    {
        $command = ConvertCurrencyCommand::create('EUR', 'USD', -100.0, $this->date);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Amount cannot be negative');

        $this->handler->handle($command);
    }
}
