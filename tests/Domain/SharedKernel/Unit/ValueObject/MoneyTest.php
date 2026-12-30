<?php

declare(strict_types=1);

namespace App\Tests\Domain\SharedKernel\Unit\ValueObject;

use App\Domain\SharedKernel\Exception\InvalidMoneyException;
use App\Domain\SharedKernel\ValueObject\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testFromIntUppercasesAndTrimsCurrency(): void
    {
        $money = Money::fromInt(1000, ' eur ');

        $this->assertSame(1000, $money->amount());
        $this->assertSame('EUR', $money->currency());
    }

    public function testFromIntThrowsWhenNegative(): void
    {
        $this->expectException(InvalidMoneyException::class);
        $this->expectExceptionMessage('Money amount cannot be negative.');

        Money::fromInt(-1);
    }

    /**
     * Range dans un entier, 1e300 donnait 0, et 1e17 un nombre negatif.
     */
    #[TestWith([1e17])]
    #[TestWith([1e300])]
    #[TestWith([-1e300])]
    #[TestWith([INF])]
    #[TestWith([NAN])]
    public function testFromEurosThrowsWhenTheAmountDoesNotFit(float $euros): void
    {
        $this->expectException(InvalidMoneyException::class);
        $this->expectExceptionMessage('Money amount is too large.');

        Money::fromEuros($euros);
    }

    public function testFromIntThrowsWhenCurrencyEmpty(): void
    {
        $this->expectException(InvalidMoneyException::class);
        $this->expectExceptionMessage('Currency cannot be empty.');

        Money::fromInt(1000, '   ');
    }

    public function testAddReturnsNewMoney(): void
    {
        $money = Money::fromInt(1000)->add(Money::fromInt(500));

        $this->assertSame(1500, $money->amount());
        $this->assertSame('EUR', $money->currency());
    }

    public function testAddThrowsWhenCurrencyDiffers(): void
    {
        $this->expectException(InvalidMoneyException::class);
        $this->expectExceptionMessage('Money must be in the same currency.');

        Money::fromInt(1000)->add(Money::fromInt(500, 'USD'));
    }

    public function testMultiplyThrowsWhenNegative(): void
    {
        $this->expectException(InvalidMoneyException::class);
        $this->expectExceptionMessage('Money multiplier must be positive.');

        Money::fromInt(1000)->multiply(-1);
    }

    public function testMultiplyReturnsNewMoney(): void
    {
        $money = Money::fromInt(1000)->multiply(3);

        $this->assertSame(3000, $money->amount());
        $this->assertSame('EUR', $money->currency());
    }

    public function testIsZero(): void
    {
        $this->assertTrue(Money::zero()->isZero());
        $this->assertFalse(Money::fromInt(1)->isZero());
    }

    #[DataProvider('invalidCurrencies')]
    public function testFromIntThrowsWhenCurrencyIsNotAThreeLetterCode(string $currency): void
    {
        $this->expectException(InvalidMoneyException::class);
        $this->expectExceptionMessage('Currency must be a three-letter code.');

        Money::fromInt(1000, $currency);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCurrencies(): iterable
    {
        yield 'word' => ['bananes'];
        yield 'too short' => ['EU'];
        yield 'digits' => ['E12'];
        yield 'symbol' => ['€'];
    }
}
