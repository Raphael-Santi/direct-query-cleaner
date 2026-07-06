<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Report;

/**
 * Результат разбора отчёта: сами строки и признак того, была ли в файле
 * колонка «Конверсии». Флаг нужен, чтобы предупредить пользователя, когда
 * данных о конверсиях нет и подсказки становятся менее надёжными.
 */
final readonly class ParsedReport
{
    /**
     * @param list<SearchQueryRow> $rows
     */
    public function __construct(
        public array $rows,
        public bool $hasConversions,
    ) {
    }
}
