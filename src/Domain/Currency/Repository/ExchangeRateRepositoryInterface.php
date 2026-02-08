<?php

declare(strict_types=1);

namespace App\Domain\Currency\Repository;

use App\Domain\Currency\ValueObject\CurrencyCode;
use App\Domain\Currency\ValueObject\ExchangeRate;

/**
 * Интерфейс репозитория курсов обмена (Domain layer).
 * Конкретная реализация — в Infrastructure.
 */
interface ExchangeRateRepositoryInterface
{
    /**
     * Находит курс для пары валют на конкретную дату.
     */
    public function findRate(
        CurrencyCode $baseCurrency,
        CurrencyCode $quoteCurrency,
        \DateTimeInterface $date,
    ): ?ExchangeRate;

    /**
     * Находит все курсы для указанной валюты на дату.
     *
     * @return ExchangeRate[]
     */
    public function findRatesByCurrency(
        CurrencyCode $currency,
        \DateTimeInterface $date,
    ): array;

    /**
     * Сохраняет курс обмена.
     */
    public function save(ExchangeRate $rate): void;

    /**
     * Удаляет курс по ID.
     */
    public function delete(int $id): void;

    /**
     * Находит все курсы с опциональной фильтрацией.
     *
     * @return ExchangeRate[]
     */
    public function findByFilters(
        ?\DateTimeInterface $date = null,
        ?CurrencyCode $currency = null,
    ): array;

    /**
     * Находит Entity по ID (для обновления).
     */
    public function find(int $id): ?object;

    /**
     * Сохраняет изменения в БД.
     */
    public function flush(): void;

    /**
     * Импортирует курсы из внешнего источника (batch-операция).
     *
     * @param array<int, array{currency: string, rate: string}> $items
     * @param callable(int $current, int $total): void|null     $onProgress
     *
     * @return array{added: int, updated: int}
     */
    public function importRates(
        \DateTimeImmutable $date,
        array $items,
        ?callable $onProgress = null,
    ): array;
}
