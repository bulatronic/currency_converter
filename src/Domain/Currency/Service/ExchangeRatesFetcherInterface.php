<?php

declare(strict_types=1);

namespace App\Domain\Currency\Service;

/**
 * Интерфейс для получения курсов из внешнего источника (ECB).
 * Абстракция находится в Domain, реализация - в Infrastructure.
 */
interface ExchangeRatesFetcherInterface
{
    /**
     * Загружает котировки на указанную дату.
     *
     * @return array{date: \DateTimeImmutable, items: array<int, array{currency: string, rate: string}>}
     *
     * @throws \RuntimeException Ошибка сети или парсинга
     */
    public function fetch(?\DateTimeInterface $date = null): array;
}
