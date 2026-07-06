<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Cli;

use DirectQueryCleaner\Analysis\SuggestionCriteria;
use DirectQueryCleaner\Analysis\WordStat;

/**
 * Форматирует результат анализа в текстовую таблицу для консоли.
 *
 * Возвращает строку, а не печатает напрямую, — так вывод можно проверить в
 * тестах, сравнив с эталоном, и не завязываться на STDOUT.
 */
final class ConsoleReport
{
    private const array HEADERS = ['Слово', 'Запросы', 'Показы', 'Клики', 'Расход', 'Конв.', 'CTR %'];

    // Выравнивание по колонкам: слово — влево (RIGHT-паддинг), числа — вправо (LEFT-паддинг).
    private const array ALIGN = [
        STR_PAD_RIGHT,
        STR_PAD_LEFT,
        STR_PAD_LEFT,
        STR_PAD_LEFT,
        STR_PAD_LEFT,
        STR_PAD_LEFT,
        STR_PAD_LEFT,
    ];

    /**
     * @param list<WordStat> $candidates уже отобранные и отсортированные кандидаты
     */
    public function render(
        array $candidates,
        SuggestionCriteria $criteria,
        int $rowsAnalyzed,
        int $wordsTotal,
        ?int $limit,
        bool $conversionsPresent,
    ): string {
        $shown = $limit !== null ? array_slice($candidates, 0, $limit) : $candidates;

        $lines = [];
        $lines[] = "Проанализировано запросов: {$rowsAnalyzed}";
        $lines[] = "Уникальных значимых слов: {$wordsTotal}";
        $lines[] = sprintf(
            'Критерии минус-слова: клики ≥ %d, конверсии ≤ %d, расход ≥ %s',
            $criteria->minClicks,
            $criteria->maxConversions,
            $this->money($criteria->minCost),
        );

        if (!$conversionsPresent) {
            $lines[] = 'ВНИМАНИЕ: колонка «Конверсии» в отчёте не найдена — считаем конверсии за 0. '
                . 'Подсказки будут просто высокочастотными словами, проверяйте вручную.';
        }

        $total = count($candidates);
        $lines[] = $limit !== null && $total > $limit
            ? "Кандидатов найдено: {$total} (показаны первые {$limit})"
            : "Кандидатов найдено: {$total}";
        $lines[] = '';

        $lines[] = $this->table($shown);

        return implode("\n", $lines);
    }

    /**
     * @param list<WordStat> $rows
     */
    private function table(array $rows): string
    {
        if ($rows === []) {
            return 'Кандидатов по заданным критериям нет.';
        }

        $matrix = [self::HEADERS];
        foreach ($rows as $stat) {
            $matrix[] = [
                $stat->word,
                (string) $stat->queries,
                $this->int($stat->impressions),
                $this->int($stat->clicks),
                $this->money($stat->cost),
                (string) $stat->conversions,
                number_format($stat->ctr(), 2, '.', ''),
            ];
        }

        $widths = $this->columnWidths($matrix);

        $out = [];
        foreach ($matrix as $rowIndex => $cells) {
            $out[] = $this->formatRow($cells, $widths);
            if ($rowIndex === 0) {
                // Разделитель под шапкой.
                $out[] = implode('  ', array_map(static fn (int $w): string => str_repeat('-', $w), $widths));
            }
        }

        return implode("\n", $out);
    }

    /**
     * @param list<list<string>> $matrix
     * @return list<int>
     */
    private function columnWidths(array $matrix): array
    {
        $widths = array_fill(0, count(self::HEADERS), 0);
        foreach ($matrix as $cells) {
            foreach ($cells as $col => $cell) {
                $widths[$col] = max($widths[$col], mb_strlen($cell, 'UTF-8'));
            }
        }

        return $widths;
    }

    /**
     * @param list<string> $cells
     * @param list<int> $widths
     */
    private function formatRow(array $cells, array $widths): string
    {
        $padded = [];
        foreach ($cells as $col => $cell) {
            $padded[] = mb_str_pad($cell, $widths[$col], ' ', self::ALIGN[$col], 'UTF-8');
        }

        return rtrim(implode('  ', $padded));
    }

    private function int(int $value): string
    {
        return number_format($value, 0, '', ' ');
    }

    private function money(float $value): string
    {
        return number_format($value, 2, ',', ' ');
    }
}
