<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Currency\ValueObject;

use App\Domain\Currency\ValueObject\CurrencyCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CurrencyCodeTest extends TestCase
{
    #[DataProvider('validCodeProvider')]
    public function testFromStringCreatesValidCurrencyCode(string $input, string $expected): void
    {
        $code = CurrencyCode::fromString($input);

        self::assertInstanceOf(CurrencyCode::class, $code);
        self::assertSame($expected, $code->toString());
        self::assertSame($expected, (string) $code);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function validCodeProvider(): iterable
    {
        yield 'uppercase' => ['USD', 'USD'];
        yield 'lowercase normalized' => ['usd', 'USD'];
        yield 'mixed case normalized' => ['Usd', 'USD'];
        yield 'with whitespace' => ['  EUR  ', 'EUR'];
        yield 'euro' => ['EUR', 'EUR'];
        yield 'japanese yen' => ['JPY', 'JPY'];
    }

    #[DataProvider('invalidCodeProvider')]
    public function testFromStringThrowsOnInvalidCode(string $invalidCode): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid currency code');

        CurrencyCode::fromString($invalidCode);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCodeProvider(): iterable
    {
        yield 'too short' => ['AB'];
        yield 'too long' => ['ABCD'];
        yield 'digits' => ['US1'];
        yield 'special chars' => ['U$D'];
        yield 'empty' => [''];
    }

    public function testEqualsReturnsTrueForSameCurrency(): void
    {
        $usd1 = CurrencyCode::fromString('USD');
        $usd2 = CurrencyCode::fromString('usd');

        self::assertTrue($usd1->equals($usd2));
    }

    public function testEqualsReturnsFalseForDifferentCurrency(): void
    {
        $usd = CurrencyCode::fromString('USD');
        $eur = CurrencyCode::fromString('EUR');

        self::assertFalse($usd->equals($eur));
    }

    public function testIsEuroReturnsTrueForEur(): void
    {
        $eur = CurrencyCode::fromString('EUR');

        self::assertTrue($eur->isEuro());
    }

    public function testIsEuroReturnsFalseForOtherCurrencies(): void
    {
        $usd = CurrencyCode::fromString('USD');
        $gbp = CurrencyCode::fromString('GBP');

        self::assertFalse($usd->isEuro());
        self::assertFalse($gbp->isEuro());
    }
}
