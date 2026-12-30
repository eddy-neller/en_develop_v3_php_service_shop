<?php

declare(strict_types=1);

namespace App\Domain\SharedKernel\ValueObject;

use App\Domain\SharedKernel\Exception\InvalidMoneyException;

final readonly class Money
{
    private function __construct(
        private int $amount,
        private string $currency,
    ) {
    }

    public static function zero(string $currency = 'EUR'): self
    {
        return self::fromInt(0, $currency);
    }

    public static function fromInt(int $amount, string $currency = 'EUR'): self
    {
        self::assertAmountNotNegative($amount);

        $normalizedCurrency = strtoupper(trim($currency));
        self::assertCurrencyIsAThreeLetterCode($normalizedCurrency);

        return new self($amount, $normalizedCurrency);
    }

    public static function fromEuros(float $euros, string $currency = 'EUR'): self
    {
        $cents = round($euros * 100);
        self::assertFitsInAnInteger($cents);

        return self::fromInt((int) $cents, $currency);
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount + $other->amount, $this->currency);
    }

    public function multiply(int $multiplier): self
    {
        $this->assertMultiplierNotNegative($multiplier);

        return new self($this->amount * $multiplier, $this->currency);
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency && $this->amount === $other->amount;
    }

    public function isZero(): bool
    {
        return 0 === $this->amount;
    }

    public function amount(): int
    {
        return $this->amount;
    }

    public function toEuros(): float
    {
        return $this->amount / 100;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw InvalidMoneyException::currenciesDiffer();
        }
    }

    private static function assertAmountNotNegative(int $amount): void
    {
        if ($amount < 0) {
            throw InvalidMoneyException::negativeAmount();
        }
    }

    /** Au-dela, PHP range n'importe quoi dans l'entier : 1e300 euros devenaient 0. */
    private static function assertFitsInAnInteger(float $amount): void
    {
        if (!is_finite($amount) || abs($amount) >= (float) PHP_INT_MAX) {
            throw InvalidMoneyException::amountTooLarge();
        }
    }

    private static function assertCurrencyIsAThreeLetterCode(string $currency): void
    {
        if ('' === $currency) {
            throw InvalidMoneyException::emptyCurrency();
        }

        if (1 !== preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw InvalidMoneyException::invalidCurrency();
        }
    }

    private function assertMultiplierNotNegative(int $multiplier): void
    {
        if ($multiplier < 0) {
            throw InvalidMoneyException::negativeMultiplier();
        }
    }
}
