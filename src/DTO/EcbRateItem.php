<?php

namespace App\DTO;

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
