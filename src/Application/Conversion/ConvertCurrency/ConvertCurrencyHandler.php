<?php

declare(strict_types=1);

namespace App\Application\Conversion\ConvertCurrency;

use App\Domain\Currency\Repository\ExchangeRateRepositoryInterface;
use App\Domain\Currency\Service\CrossRateResolver;
use App\Domain\Currency\ValueObject\CurrencyCode;
use App\Domain\Currency\ValueObject\Money;

/**
 * Handler для use case конвертации валют.
 * Оркеструет Domain Services и Repository.
 */
final readonly class ConvertCurrencyHandler
{
    public function __construct(
        private ExchangeRateRepositoryInterface $rateRepository,
        private CrossRateResolver $crossRateResolver,
    ) {
    }

    /**
     * @throws ConversionException
     */
    public function handle(ConvertCurrencyCommand $command): ConvertCurrencyResult
    {
        $money = Money::of($command->amount, $command->from);

        // Если валюты одинаковые
        if ($command->from->equals($command->to)) {
            return ConvertCurrencyResult::fromMoney($money, $money, 1.0);
        }

        // Пытаемся найти прямой курс
        $directRate = $this->rateRepository->findRate(
            $command->from,
            $command->to,
            $command->date
        );

        if (null !== $directRate) {
            $converted = $directRate->convert($money);

            return ConvertCurrencyResult::fromMoney(
                $money,
                $converted,
                $directRate->rate(),
                false
            );
        }

        // Прямого курса нет — пробуем кросс-курс через EUR
        return $this->convertViaCross($money, $command->to, $command->date);
    }

    /**
     * @throws ConversionException
     */
    private function convertViaCross(
        Money $money,
        CurrencyCode $targetCurrency,
        \DateTimeImmutable $date,
    ): ConvertCurrencyResult {
        $eurCode = CurrencyCode::fromString('EUR');
        $fromCurrency = $money->currency();

        // Получаем курсы FROM -> EUR и EUR -> TO
        $fromToEur = $this->getRateOrThrow($fromCurrency, $eurCode, $date);
        $eurToTarget = $this->getRateOrThrow($eurCode, $targetCurrency, $date);

        // Выполняем кросс-конвертацию
        $converted = $this->crossRateResolver->convertViaCross(
            $money,
            $fromToEur,
            $eurToTarget
        );

        // Вычисляем эффективный кросс-курс
        $crossRate = $fromToEur->rate() * $eurToTarget->rate();

        return ConvertCurrencyResult::fromMoney(
            $money,
            $converted,
            $crossRate,
            true
        );
    }

    /**
     * @throws ConversionException
     */
    private function getRateOrThrow(
        CurrencyCode $from,
        CurrencyCode $to,
        \DateTimeImmutable $date,
    ): \App\Domain\Currency\ValueObject\ExchangeRate {
        $rate = $this->rateRepository->findRate($from, $to, $date);

        if (null === $rate) {
            throw ConversionException::rateNotFound($from, $to, $date);
        }

        return $rate;
    }
}
