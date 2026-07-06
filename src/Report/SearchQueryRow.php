<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Report;

/**
 * Одна строка отчёта «Поисковые запросы»: сам запрос и его метрики.
 *
 * Это неизменяемый (readonly) value-объект: после создания поля менять нельзя.
 * Так строку нельзя случайно «испортить» в процессе анализа — что упрощает
 * рассуждение о коде и тестирование.
 */
final readonly class SearchQueryRow
{
    public function __construct(
        public string $query,
        public int $impressions,
        public int $clicks,
        public float $cost,
        public int $conversions,
    ) {
    }
}
