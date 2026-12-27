<?php

declare(strict_types=1);

namespace App\Tests\Domain\SharedKernel\Unit\ValueObject;

use App\Domain\SharedKernel\Exception\InvalidUuidException;
use App\Domain\SharedKernel\ValueObject\Uuid;
use PHPUnit\Framework\TestCase;

final class UuidTest extends TestCase
{
    private const string VALID_UUID = '550e8400-e29b-41d4-a716-446655440000';

    public function testFromStringCreatesUuid(): void
    {
        $uuid = Uuid::fromString(self::VALID_UUID);

        $this->assertSame(self::VALID_UUID, $uuid->toString());
        $this->assertSame(self::VALID_UUID, (string) $uuid);
    }

    public function testFromStringRejectsEmptyValue(): void
    {
        $this->expectException(InvalidUuidException::class);
        $this->expectExceptionMessage('Invalid Uuid: ');

        Uuid::fromString(' ');
    }

    public function testFromStringRejectsInvalidUuid(): void
    {
        $this->expectException(InvalidUuidException::class);
        $this->expectExceptionMessage('Invalid Uuid: not-a-uuid');

        Uuid::fromString('not-a-uuid');
    }

    /** `$` accepte un saut de ligne final sans le modificateur `D`. */
    public function testFromStringRejectsATrailingNewline(): void
    {
        $this->expectException(InvalidUuidException::class);

        Uuid::fromString(self::VALID_UUID . "\n");
    }

    /** Un UUID se compare sans tenir compte de la casse (RFC 4122) : une seule forme est gardée. */
    public function testFromStringNormalizesToLowercase(): void
    {
        $uuid = Uuid::fromString(strtoupper(self::VALID_UUID));

        $this->assertSame(self::VALID_UUID, $uuid->toString());
        $this->assertTrue($uuid->equals(Uuid::fromString(self::VALID_UUID)));
    }

    public function testEqualsComparesByValue(): void
    {
        $uuid = Uuid::fromString(self::VALID_UUID);
        $same = Uuid::fromString(self::VALID_UUID);
        $other = Uuid::fromString('123e4567-e89b-12d3-a456-426614174001');

        $this->assertTrue($uuid->equals($same));
        $this->assertFalse($uuid->equals($other));
    }
}
