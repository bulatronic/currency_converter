<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Currency\Service;

use App\Domain\Currency\Service\CrossRateResolver;
use App\Domain\Currency\ValueObject\CurrencyCode;
use App\Domain\Currency\ValueObject\ExchangeRate;
use App\Domain\Currency\ValueObject\Money;
use PHPUnit\Framework\TestCase;

final class CrossRateResolverTest extends TestCase
{
    private CrossRateResolver $resolver;

    private \DateTimeImmutable $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new CrossRateResolver();
        $this->date = new \DateTimeImmutable('2024-01-15');
    }

    public function testConvertViaCrossConvertsThroughIntermediate(): void
    {
        // USD -> EUR (rate 0.85) -> GBP (rate 0.87)
        $usd = CurrencyCode::fromString('USD');
        $eur = CurrencyCode::fromString('EUR');
        $gbp = CurrencyCode::fromString('GBP');

        $usdToEur = ExchangeRate::create($usd, $eur, 0.85, $this->date);
        $eurToGbp = ExchangeRate::create($eur, $gbp, 0.87, $this->date);

        $money = Money::of(100.0, $usd);
        $result = $this->resolver->convertViaCross($money, $usdToEur, $eurToGbp);

        // 100 USD -> 85 EUR -> 73.95 GBP
        self::assertSame(73.95, $result->amount());
        self::assertSame('GBP', $result->currency()->toString());
    }

    public function testCalculateCrossRateComputesCorrectRate(): void
    {
        $usd = CurrencyCode::fromString('USD');
        $eur = CurrencyCode::fromString('EUR');
        $gbp = CurrencyCode::fromString('GBP');

        $usdToEur = ExchangeRate::create($usd, $eur, 0.85, $this->date);
        $eurToGbp = ExchangeRate::create($eur, $gbp, 0.87, $this->date);

        $crossRate = $this->resolver->calculateCrossRate($usd, $gbp, $usdToEur, $eurToGbp, $this->date);

        self::assertSame($usd, $crossRate->baseCurrency());
        self::assertSame($gbp, $crossRate->quoteCurrency());
        self::assertEqualsWithDelta(0.7395, $crossRate->rate(), 0.0001);
    }

    public function testCalculateCrossRateThrowsWhenFirstRateNotToEur(): void
    {
        $usd = CurrencyCode::fromString('USD');
        $eur = CurrencyCode::fromString('EUR');
        $gbp = CurrencyCode::fromString('GBP');

        $eurToUsd = ExchangeRate::create($eur, $usd, 1.18, $this->date);
        $eurToGbp = ExchangeRate::create($eur, $gbp, 0.87, $this->date);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('First rate must be to EUR');

        $this->resolver->calculateCrossRate($usd, $gbp, $eurToUsd, $eurToGbp, $this->date);
    }

    public function testCalculateCrossRateThrowsWhenSecondRateNotFromEur(): void
    {
        $usd = CurrencyCode::fromString('USD');
        $eur = CurrencyCode::fromString('EUR');
        $gbp = CurrencyCode::fromString('GBP');

        $usdToEur = ExchangeRate::create($usd, $eur, 0.85, $this->date);
        $gbpToEur = ExchangeRate::create($gbp, $eur, 1.15, $this->date);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Second rate must be from EUR');

        $this->resolver->calculateCrossRate($usd, $gbp, $usdToEur, $gbpToEur, $this->date);
    }

    public function testNeedsCrossConversionReturnsTrueWhenBothNonEuro(): void
    {
        $usd = CurrencyCode::fromString('USD');
        $gbp = CurrencyCode::fromString('GBP');

        self::assertTrue($this->resolver->needsCrossConversion($usd, $gbp));
    }

    public function testNeedsCrossConversionReturnsFalseWhenFromIsEuro(): void
    {
        $eur = CurrencyCode::fromString('EUR');
        $usd = CurrencyCode::fromString('USD');

        self::assertFalse($this->resolver->needsCrossConversion($eur, $usd));
    }

    public function testNeedsCrossConversionReturnsFalseWhenToIsEuro(): void
    {
        $usd = CurrencyCode::fromString('USD');
        $eur = CurrencyCode::fromString('EUR');

        self::assertFalse($this->resolver->needsCrossConversion($usd, $eur));
    }

    public function testNeedsCrossConversionReturnsFalseWhenBothEuro(): void
    {
        $eur = CurrencyCode::fromString('EUR');

        self::assertFalse($this->resolver->needsCrossConversion($eur, $eur));
    }
}
