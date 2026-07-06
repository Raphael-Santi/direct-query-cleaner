<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Tests\Cli;

use DirectQueryCleaner\Analysis\SuggestionCriteria;
use DirectQueryCleaner\Analysis\WordStat;
use DirectQueryCleaner\Cli\ConsoleReport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConsoleReport::class)]
final class ConsoleReportTest extends TestCase
{
    private function candidate(string $word, float $cost): WordStat
    {
        return new WordStat($word, queries: 1, impressions: 100, clicks: 10, cost: $cost, conversions: 0);
    }

    public function testRendersCandidateWordAndCount(): void
    {
        $out = (new ConsoleReport())->render(
            candidates: [$this->candidate('ремонт', 100.0)],
            criteria: new SuggestionCriteria(),
            rowsAnalyzed: 5,
            wordsTotal: 3,
            limit: null,
            conversionsPresent: true,
        );

        self::assertStringContainsString('Кандидатов найдено: 1', $out);
        self::assertStringContainsString('ремонт', $out);
    }

    public function testShowsMessageWhenNoCandidates(): void
    {
        $out = (new ConsoleReport())->render([], new SuggestionCriteria(), 5, 3, null, true);

        self::assertStringContainsString('Кандидатов по заданным критериям нет.', $out);
    }

    public function testWarnsWhenConversionsColumnAbsent(): void
    {
        $out = (new ConsoleReport())->render([], new SuggestionCriteria(), 5, 3, null, false);

        self::assertStringContainsString('ВНИМАНИЕ', $out);
    }

    public function testLimitTruncatesDisplayedRows(): void
    {
        $out = (new ConsoleReport())->render(
            candidates: [$this->candidate('дорогое', 500.0), $this->candidate('дешёвое', 100.0)],
            criteria: new SuggestionCriteria(),
            rowsAnalyzed: 5,
            wordsTotal: 3,
            limit: 1,
            conversionsPresent: true,
        );

        self::assertStringContainsString('показаны первые 1', $out);
        self::assertStringContainsString('дорогое', $out);
        self::assertStringNotContainsString('дешёвое', $out);
    }
}
