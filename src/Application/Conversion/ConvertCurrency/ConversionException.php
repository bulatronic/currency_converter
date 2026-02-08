<?php

declare(strict_types=1);

namespace App\Application\Conversion\ConvertCurrency;

use App\Domain\Currency\ValueObject\CurrencyCode;

/**
 * Исключение для ошибок конвертации валют.
 */
final class ConversionException extends \RuntimeException
{
    public static function rateNotFound(
        CurrencyCode $from,
        CurrencyCode $to,
        \DateTimeImmutable $date,
    ): self {
        return new self(
            sprintf(
                'Exchange rate not found for %s/%s on %s',
                $from->toString(),
                $to->toString(),
                $date->format('Y-m-d')
            )
        );
    }

    public static function invalidAmount(float $amount): self
    {
        return new self(sprintf('Invalid amount: %f', $amount));
    }
}
