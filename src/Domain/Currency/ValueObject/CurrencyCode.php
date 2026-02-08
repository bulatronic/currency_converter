<?php

declare(strict_types=1);

namespace App\Domain\Currency\ValueObject;

/**
 * Value Object для кода валюты (ISO 4217).
 * Immutable, валидируется при создании.
 */
final readonly class CurrencyCode implements \Stringable
{
    private function __construct(
        private string $code,
    ) {
    }

    public static function fromString(string $code): self
    {
        $normalized = strtoupper(trim($code));

        if (!preg_match('/^[A-Z]{3}$/', $normalized)) {
            throw new \InvalidArgumentException(sprintf('Invalid currency code: "%s". Expected 3 uppercase letters.', $code));
        }

        return new self($normalized);
    }

    public function toString(): string
    {
        return $this->code;
    }

    public function __toString(): string
    {
        return $this->code;
    }

    public function equals(self $other): bool
    {
        return $this->code === $other->code;
    }

    public function isEuro(): bool
    {
        return 'EUR' === $this->code;
    }
}
