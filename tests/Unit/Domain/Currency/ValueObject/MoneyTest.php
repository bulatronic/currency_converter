<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Currency\ValueObject;

use App\Domain\Currency\ValueObject\CurrencyCode;
use App\Domain\Currency\ValueObject\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testOfCreatesMoneyWithAmountAndCurrency(): void
    {
        $usd = CurrencyCode::fromString('USD');
        $money = Money::of(100.50, $usd);

        self::assertSame(100.50, $money->amount());
        self::assertSame($usd, $money->currency());
    }

    public function testOfThrowsOnNegativeAmount(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Amount cannot be negative');

        Money::of(-10.0, CurrencyCode::fromString('USD'));
    }

    public function testOfAcceptsZero(): void
    {
        $money = Money::of(0.0, CurrencyCode::fromString('EUR'));

        self::assertSame(0.0, $money->amount());
    }

    public function testMultiplyReturnsNewMoneyWithMultipliedAmount(): void
    {
        $money = Money::of(100.0, CurrencyCode::fromString('USD'));
        $result = $money->multiply(1.5);

        self::assertSame(150.0, $result->amount());
        self::assertSame('USD', $result->currency()->toString());
        self::assertNotSame($money, $result);
    }

    public function testMultiplyRoundsToTwoDecimals(): void
    {
        $money = Money::of(100.0, CurrencyCode::fromString('USD'));
        $result = $money->multiply(1.333);

        self::assertSame(133.3, $result->amount());
    }

    public function testWithCurrencyReturnsNewMoneyWithDifferentCurrency(): void
    {
        $usd = CurrencyCode::fromString('USD');
        $eur = CurrencyCode::fromString('EUR');
        $money = Money::of(100.0, $usd);
        $result = $money->withCurrency($eur);

        self::assertSame(100.0, $result->amount());
        self::assertSame('EUR', $result->currency()->toString());
        self::assertSame('USD', $money->currency()->toString());
    }
}
