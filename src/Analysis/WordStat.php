<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Analysis;

/**
 * Агрегированная статистика по одному слову: сколько запросов его содержат
 * и какие суммарные метрики этих запросов.
 *
 * Неизменяемый value-объект — результат работы FrequencyAnalyzer.
 */
final readonly class WordStat
{
    public function __construct(
        public string $word,
        public int $queries,
        public int $impressions,
        public int $clicks,
        public float $cost,
        public int $conversions,
    ) {
    }

    /**
     * CTR (%) — доля кликов от показов. Показов может не быть (0), поэтому
     * защищаемся от деления на ноль.
     */
    public function ctr(): float
    {
        return $this->impressions > 0
            ? $this->clicks / $this->impressions * 100
            : 0.0;
    }
}
