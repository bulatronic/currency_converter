<?php

declare(strict_types=1);

namespace App\Domain\Currency\Service;

use App\Domain\Currency\ValueObject\CurrencyCode;
use App\Domain\Currency\ValueObject\ExchangeRate;
use App\Domain\Currency\ValueObject\Money;

/**
 * Domain Service для вычисления кросс-курсов через EUR.
 * Чистая бизнес-логика без внешних зависимостей.
 */
final readonly class CrossRateResolver
{
    /**
     * Конвертирует деньги через промежуточную валюту (обычно EUR).
     *
     * Логика:
     * - USD -> GBP через EUR = (USD -> EUR) * (EUR -> GBP)
     * - rate(USD/EUR) * rate(EUR/GBP) = rate(USD/GBP)
     *
     * @param ExchangeRate $fromToIntermediate   Курс FROM -> INTERMEDIATE (например USD -> EUR)
     * @param ExchangeRate $intermediateToTarget Курс INTERMEDIATE -> TO (например EUR -> GBP)
     */
    public function convertViaCross(
        Money $money,
        ExchangeRate $fromToIntermediate,
        ExchangeRate $intermediateToTarget,
    ): Money {
        // Шаг 1: конвертируем в промежуточную валюту
        $intermediate = $fromToIntermediate->convert($money);

        // Шаг 2: конвертируем из промежуточной в целевую
        return $intermediateToTarget->convert($intermediate);
    }

    /**
     * Вычисляет кросс-курс для пары through EUR.
     * Пример: USD/GBP = (USD/EUR) * (EUR/GBP).
     */
    public function calculateCrossRate(
        CurrencyCode $from,
        CurrencyCode $to,
        ExchangeRate $fromToEur,
        ExchangeRate $eurToTarget,
        \DateTimeImmutable $date,
    ): ExchangeRate {
        // Валидация входных курсов
        if (!$fromToEur->quoteCurrency()->isEuro()) {
            throw new \InvalidArgumentException('First rate must be to EUR');
        }
        if (!$eurToTarget->baseCurrency()->isEuro()) {
            throw new \InvalidArgumentException('Second rate must be from EUR');
        }

        $crossRate = $fromToEur->rate() * $eurToTarget->rate();

        return ExchangeRate::create($from, $to, $crossRate, $date);
    }

    /**
     * Проверяет, нужен ли кросс-курс для конвертации.
     */
    public function needsCrossConversion(CurrencyCode $from, CurrencyCode $to): bool
    {
        // Если одна из валют EUR, кросс не нужен
        return !$from->isEuro() && !$to->isEuro();
    }
}
