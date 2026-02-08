<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Currency\ValueObject;

use App\Domain\Currency\ValueObject\CurrencyCode;
use App\Domain\Currency\ValueObject\ExchangeRate;
use App\Domain\Currency\ValueObject\Money;
use PHPUnit\Framework\TestCase;

final class ExchangeRateTest extends TestCase
{
    private \DateTimeImmutable $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->date = new \DateTimeImmutable('2024-01-15');
    }

    public function testCreateReturnsExchangeRate(): void
    {
        $eur = CurrencyCode::fromString('EUR');
        $usd = CurrencyCode::fromString('USD');
        $rate = ExchangeRate::create($eur, $usd, 1.18, $this->date);

        self::assertSame($eur, $rate->baseCurrency());
        self::assertSame($usd, $rate->quoteCurrency());
        self::assertSame(1.18, $rate->rate());
        self::assertSame($this->date, $rate->date());
    }

    public function testCreateThrowsOnZeroOrNegativeRate(): void
    {
        $eur = CurrencyCode::fromString('EUR');
        $usd = CurrencyCode::fromString('USD');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Exchange rate must be positive');

        ExchangeRate::create($eur, $usd, 0, $this->date);
    }

    public function testCreateThrowsOnNegativeRate(): void
    {
        $eur = CurrencyCode::fromString('EUR');
        $usd = CurrencyCode::fromString('USD');

        $this->expectException(\InvalidArgumentException::class);

        ExchangeRate::create($eur, $usd, -1.0, $this->date);
    }

    public function testInvertSwapsCurrenciesAndInvertsRate(): void
    {
        $eur = CurrencyCode::fromString('EUR');
        $usd = CurrencyCode::fromString('USD');
        $rate = ExchangeRate::create($eur, $usd, 1.18, $this->date);
        $inverted = $rate->invert();

        self::assertSame($usd, $inverted->baseCurrency());
        self::assertSame($eur, $inverted->quoteCurrency());
        self::assertEqualsWithDelta(1 / 1.18, $inverted->rate(), 0.0001);
    }

    public function testConvertAppliesRateToMoney(): void
    {
        $eur = CurrencyCode::fromString('EUR');
        $usd = CurrencyCode::fromString('USD');
        $rate = ExchangeRate::create($eur, $usd, 1.18, $this->date);
        $money = Money::of(100.0, $eur);

        $result = $rate->convert($money);

        self::assertSame(118.0, $result->amount());
        self::assertSame('USD', $result->currency()->toString());
    }

    public function testConvertRoundsToTwoDecimals(): void
    {
        $eur = CurrencyCode::fromString('EUR');
        $usd = CurrencyCode::fromString('USD');
        $rate = ExchangeRate::create($eur, $usd, 1.333, $this->date);
        $money = Money::of(100.0, $eur);

        $result = $rate->convert($money);

        self::assertSame(133.3, $result->amount());
    }

    public function testConvertThrowsWhenMoneyCurrencyDoesNotMatchBase(): void
    {
        $eur = CurrencyCode::fromString('EUR');
        $usd = CurrencyCode::fromString('USD');
        $rate = ExchangeRate::create($eur, $usd, 1.18, $this->date);
        $money = Money::of(100.0, $usd); // Wrong currency

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot convert');

        $rate->convert($money);
    }
}
