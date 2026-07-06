<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Tests\Analysis;

use DirectQueryCleaner\Analysis\NegativeKeywordSuggester;
use DirectQueryCleaner\Analysis\SuggestionCriteria;
use DirectQueryCleaner\Analysis\WordStat;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(NegativeKeywordSuggester::class)]
#[CoversClass(SuggestionCriteria::class)]
final class NegativeKeywordSuggesterTest extends TestCase
{
    /**
     * @return list<WordStat>
     */
    private function sampleStats(): array
    {
        return [
            new WordStat('ремонт', queries: 3, impressions: 1000, clicks: 5, cost: 100.0, conversions: 0),
            new WordStat('купить', queries: 2, impressions: 500, clicks: 10, cost: 200.0, conversions: 2),
            new WordStat('отзывы', queries: 1, impressions: 300, clicks: 1, cost: 300.0, conversions: 0),
        ];
    }

    public function testKeepsOnlyWordsWithoutConversions(): void
    {
        $result = (new NegativeKeywordSuggester())->suggest($this->sampleStats(), new SuggestionCriteria());

        // «купить» имеет конверсии — в кандидаты не попадает.
        $words = array_map(static fn (WordStat $s): string => $s->word, $result);
        self::assertNotContains('купить', $words);
    }

    public function testSortsByCostDescending(): void
    {
        $result = (new NegativeKeywordSuggester())->suggest($this->sampleStats(), new SuggestionCriteria());

        // Дороже всего обходится «отзывы» (300) — оно должно быть первым.
        self::assertSame(['отзывы', 'ремонт'], array_map(static fn (WordStat $s): string => $s->word, $result));
    }

    public function testMinClicksThresholdFiltersLowTrafficWords(): void
    {
        // Порог 5 кликов отсекает «отзывы» (1 клик), оставляя «ремонт» (5 кликов).
        $criteria = new SuggestionCriteria(minClicks: 5);

        $result = (new NegativeKeywordSuggester())->suggest($this->sampleStats(), $criteria);

        self::assertSame(['ремонт'], array_map(static fn (WordStat $s): string => $s->word, $result));
    }

    public function testMinCostThresholdFiltersCheapWords(): void
    {
        $criteria = new SuggestionCriteria(minCost: 250.0);

        $result = (new NegativeKeywordSuggester())->suggest($this->sampleStats(), $criteria);

        self::assertSame(['отзывы'], array_map(static fn (WordStat $s): string => $s->word, $result));
    }
}
