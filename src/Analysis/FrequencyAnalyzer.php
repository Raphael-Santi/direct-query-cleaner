<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Analysis;

use DirectQueryCleaner\Report\SearchQueryRow;

/**
 * Считает статистику по словам: для каждого слова суммирует метрики всех
 * запросов, в которых оно встретилось.
 *
 * Идея анализа: если слово раз за разом приходит с кликами, но без конверсий,
 * оно кандидат в минус-слова. Чтобы это увидеть, метрики отдельных запросов
 * нужно «схлопнуть» на уровень слов — этим и занят анализатор.
 */
final class FrequencyAnalyzer
{
    public function __construct(
        private readonly QueryTokenizer $tokenizer,
    ) {
    }

    /**
     * @param iterable<SearchQueryRow> $rows
     * @return list<WordStat>
     */
    public function analyze(iterable $rows): array
    {
        /** @var array<string, array{queries:int, impressions:int, clicks:int, cost:float, conversions:int}> $acc */
        $acc = [];

        foreach ($rows as $row) {
            foreach ($this->tokenizer->tokenize($row->query) as $word) {
                $bucket = $acc[$word] ?? [
                    'queries' => 0,
                    'impressions' => 0,
                    'clicks' => 0,
                    'cost' => 0.0,
                    'conversions' => 0,
                ];

                $bucket['queries']++;
                $bucket['impressions'] += $row->impressions;
                $bucket['clicks'] += $row->clicks;
                $bucket['cost'] += $row->cost;
                $bucket['conversions'] += $row->conversions;

                $acc[$word] = $bucket;
            }
        }

        // Превращаем накопитель (удобный для суммирования) в неизменяемые WordStat.
        $stats = [];
        foreach ($acc as $word => $bucket) {
            $stats[] = new WordStat(
                word: $word,
                queries: $bucket['queries'],
                impressions: $bucket['impressions'],
                clicks: $bucket['clicks'],
                cost: $bucket['cost'],
                conversions: $bucket['conversions'],
            );
        }

        return $stats;
    }
}
