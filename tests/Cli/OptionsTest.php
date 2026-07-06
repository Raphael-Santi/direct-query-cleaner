<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Tests\Cli;

use DirectQueryCleaner\Cli\Options;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Options::class)]
final class OptionsTest extends TestCase
{
    public function testParsesPositionalPathAndAppliesDefaults(): void
    {
        $options = Options::fromArgv(['bin', 'report.csv']);

        self::assertSame('report.csv', $options->inputPath);
        self::assertSame(1, $options->minClicks);
        self::assertSame(0, $options->maxConversions);
        self::assertSame(0.0, $options->minCost);
        self::assertNull($options->limit);
        self::assertNull($options->outputPath);
        self::assertFalse($options->help);
    }

    public function testParsesAllFlags(): void
    {
        $options = Options::fromArgv([
            'bin',
            'report.csv',
            '--min-clicks=5',
            '--max-conversions=1',
            '--min-cost=300.5',
            '--limit=20',
            '--output=negatives.txt',
            '--delimiter=;',
        ]);

        self::assertSame(5, $options->minClicks);
        self::assertSame(1, $options->maxConversions);
        self::assertSame(300.5, $options->minCost);
        self::assertSame(20, $options->limit);
        self::assertSame('negatives.txt', $options->outputPath);
        self::assertSame(';', $options->delimiter);
    }

    public function testCriteriaIsBuiltFromOptions(): void
    {
        $criteria = Options::fromArgv(['bin', 'r.csv', '--min-clicks=3', '--min-cost=100'])->criteria();

        self::assertSame(3, $criteria->minClicks);
        self::assertSame(100.0, $criteria->minCost);
    }

    public function testHelpFlagIsRecognised(): void
    {
        self::assertTrue(Options::fromArgv(['bin', '--help'])->help);
        self::assertTrue(Options::fromArgv(['bin', '-h'])->help);
    }

    public function testThrowsOnUnknownFlag(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Options::fromArgv(['bin', 'r.csv', '--unknown']);
    }

    public function testThrowsWhenInputPathMissing(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Options::fromArgv(['bin', '--min-clicks=5']);
    }

    public function testThrowsOnNonNumericThreshold(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Options::fromArgv(['bin', 'r.csv', '--min-clicks=abc']);
    }
}
