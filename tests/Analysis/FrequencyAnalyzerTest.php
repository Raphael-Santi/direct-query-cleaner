<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Tests\Analysis;

use DirectQueryCleaner\Analysis\FrequencyAnalyzer;
use DirectQueryCleaner\Analysis\QueryTokenizer;
use DirectQueryCleaner\Analysis\StopWords;
use DirectQueryCleaner\Analysis\WordStat;
use DirectQueryCleaner\Report\SearchQueryRow;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FrequencyAnalyzer::class)]
#[CoversClass(WordStat::class)]
final class FrequencyAnalyzerTest extends TestCase
{
    private function analyzer(): FrequencyAnalyzer
    {
        // Пустой список стоп-слов — чтобы тест зависел только от логики агрегации.
        return new FrequencyAnalyzer(new QueryTokenizer(new StopWords([])));
    }

    public function testAggregatesMetricsPerWordAcrossQueries(): void
    {
        $rows = [
            new SearchQueryRow('купить пылесос', impressions: 100, clicks: 10, cost: 50.0, conversions: 1),
            new SearchQueryRow('пылесос дёшево', impressions: 200, clicks: 20, cost: 30.0, conversions: 0),
        ];

        $stat = $this->findWord($this->analyzer()->analyze($rows), 'пылесос');

        // «пылесос» встретился в двух запросах — метрики обоих суммируются.
        self::assertSame(2, $stat->queries);
        self::assertSame(300, $stat->impressions);
        self::assertSame(30, $stat->clicks);
        self::assertSame(80.0, $stat->cost);
        self::assertSame(1, $stat->conversions);
    }

    public function testCtrIsComputedFromClicksAndImpressions(): void
    {
        $rows = [new SearchQueryRow('пылесос', impressions: 200, clicks: 10, cost: 0.0, conversions: 0)];

        $stat = $this->findWord($this->analyzer()->analyze($rows), 'пылесос');

        self::assertSame(5.0, $stat->ctr());
    }

    public function testCtrIsZeroWhenNoImpressions(): void
    {
        // Защита от деления на ноль: без показов CTR = 0, а не ошибка.
        $stat = new WordStat('x', queries: 1, impressions: 0, clicks: 5, cost: 0.0, conversions: 0);

        self::assertSame(0.0, $stat->ctr());
    }

    /**
     * @param list<WordStat> $stats
     */
    private function findWord(array $stats, string $word): WordStat
    {
        foreach ($stats as $stat) {
            if ($stat->word === $word) {
                return $stat;
            }
        }

        self::fail("Слово «{$word}» не найдено в результатах анализа.");
    }
}
