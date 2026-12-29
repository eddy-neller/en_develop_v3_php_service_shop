<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Unit\Adapter\Slug;

use App\Domain\SharedKernel\Exception\InvalidSlugException;
use App\Infrastructure\Adapter\Slug\SymfonySlugGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SymfonySlugGeneratorTest extends TestCase
{
    public function testGenerateTransliteratesAndDropsPunctuation(): void
    {
        $this->assertSame('ecran-27-pouces', new SymfonySlugGenerator()->generate('Écran 27 pouces !')->toString());
    }

    #[DataProvider('provideTextsWithoutLetterOrDigit')]
    public function testGenerateRefusesATextWithoutLetterOrDigit(string $value): void
    {
        $this->expectException(InvalidSlugException::class);
        $this->expectExceptionMessage('The title must contain at least one letter or digit.');

        new SymfonySlugGenerator()->generate($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideTextsWithoutLetterOrDigit(): iterable
    {
        yield 'punctuation' => ['!!!'];
        yield 'emojis' => ['🎉🎉🎉'];
        yield 'non-breaking spaces' => ["\u{a0}\u{a0}"];
    }
}
