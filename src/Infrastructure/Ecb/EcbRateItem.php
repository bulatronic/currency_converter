<?php

declare(strict_types=1);

namespace App\Infrastructure\Ecb;

/**
 * Одна запись котировки из XML ECB (валюта + курс к EUR).
 */
final readonly class EcbRateItem
{
    public function __construct(
        public string $currency,
        public string $rate,
    ) {
    }
}
