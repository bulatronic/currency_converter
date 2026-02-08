<?php

declare(strict_types=1);

namespace App\UserInterface\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * HTTP Request DTO для конвертации валют.
 * Валидация на уровне transport layer.
 */
final readonly class ConvertCurrencyRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Поле "from" обязательно')]
        #[Assert\Length(exactly: 3, exactMessage: 'Код валюты должен содержать 3 символа')]
        #[Assert\Regex(pattern: '/^[A-Z]{3}$/', message: 'Код валюты должен состоять из 3 заглавных букв')]
        public string $from,

        #[Assert\NotBlank(message: 'Поле "to" обязательно')]
        #[Assert\Length(exactly: 3, exactMessage: 'Код валюты должен содержать 3 символа')]
        #[Assert\Regex(pattern: '/^[A-Z]{3}$/', message: 'Код валюты должен состоять из 3 заглавных букв')]
        public string $to,

        #[Assert\NotBlank(message: 'Поле "amount" обязательно')]
        #[Assert\Positive(message: 'Сумма должна быть положительной')]
        public float $amount,

        #[Assert\Regex(pattern: '/^\d{4}-\d{2}-\d{2}$/', message: 'Дата должна быть в формате Y-m-d')]
        public ?string $date = null,
    ) {
    }

    /**
     * Парсит дату из строки или возвращает сегодня.
     */
    public function getDate(): \DateTimeImmutable
    {
        if (null === $this->date || '' === $this->date) {
            return new \DateTimeImmutable();
        }

        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $this->date);
        if (false === $parsed) {
            throw new \InvalidArgumentException('Invalid date format');
        }

        return $parsed;
    }
}
