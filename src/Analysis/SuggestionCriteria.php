<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Analysis;

use InvalidArgumentException;

/**
 * Пороги, по которым слово признаётся кандидатом в минус-слова.
 *
 * Смысл по умолчанию: слово, которое принесло хотя бы один клик, но ноль
 * конверсий, — уже подозрительно. Пороги вынесены в отдельный объект, чтобы
 * их можно было настраивать флагами CLI, не трогая логику отбора.
 */
final readonly class SuggestionCriteria
{
    public function __construct(
        public int $minClicks = 1,
        public int $maxConversions = 0,
        public float $minCost = 0.0,
    ) {
        if ($this->minClicks < 0 || $this->maxConversions < 0 || $this->minCost < 0) {
            throw new InvalidArgumentException('Пороги критериев не могут быть отрицательными.');
        }
    }
}
