<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Analysis;

/**
 * Отбирает из статистики слов кандидатов в минус-слова по заданным критериям
 * и сортирует их по убыванию «слитого» расхода — сверху то, что дороже всего
 * обходится без отдачи.
 */
final class NegativeKeywordSuggester
{
    /**
     * @param list<WordStat> $stats
     * @return list<WordStat>
     */
    public function suggest(array $stats, SuggestionCriteria $criteria): array
    {
        $candidates = array_values(array_filter(
            $stats,
            static fn (WordStat $stat): bool =>
                $stat->conversions <= $criteria->maxConversions
                && $stat->clicks >= $criteria->minClicks
                && $stat->cost >= $criteria->minCost,
        ));

        // Сортируем по расходу, при равенстве — по числу кликов (оба по убыванию).
        // Сравнение массивов в PHP поэлементное, поэтому [cost, clicks] даёт
        // нужный составной ключ одним оператором.
        usort(
            $candidates,
            static fn (WordStat $a, WordStat $b): int =>
                [$b->cost, $b->clicks] <=> [$a->cost, $a->clicks],
        );

        return $candidates;
    }
}
