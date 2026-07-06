<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Report;

use RuntimeException;

/**
 * Превращает «сырые» строки CSV в типизованные SearchQueryRow.
 *
 * Отвечает за смысл данных: находит строку заголовков, сопоставляет колонки
 * файла с нужными нам логическими колонками (ReportColumn) и разбирает числа
 * в русском формате Директа. Работает с массивами, а не с файлами, — поэтому
 * легко покрывается юнит-тестами.
 */
final class ReportParser
{
    /**
     * Сколько первых строк просматривать в поисках заголовка. Директ иногда
     * добавляет над таблицей строки с названием отчёта и периодом.
     */
    private const int HEADER_SEARCH_LIMIT = 15;

    /**
     * @param list<list<string>> $rows строки, полученные из CsvReader
     */
    public function parse(array $rows): ParsedReport
    {
        $headerIndex = $this->findHeaderIndex($rows);
        $columns = $this->mapColumns($rows[$headerIndex]);

        $result = [];
        foreach (array_slice($rows, $headerIndex + 1) as $cells) {
            $query = $this->cell($cells, $columns[ReportColumn::Query->value]);

            // Пропускаем пустые строки и итоговую строку «Итого», которую Директ
            // дописывает в конец отчёта.
            if ($query === '' || $this->isTotalsRow($query)) {
                continue;
            }

            $result[] = new SearchQueryRow(
                query: $query,
                impressions: $this->toInt($this->cell($cells, $columns[ReportColumn::Impressions->value])),
                clicks: $this->toInt($this->cell($cells, $columns[ReportColumn::Clicks->value])),
                cost: $this->toFloat($this->cell($cells, $columns[ReportColumn::Cost->value])),
                conversions: $this->toInt($this->cell($cells, $columns[ReportColumn::Conversions->value] ?? null)),
            );
        }

        return new ParsedReport($result, isset($columns[ReportColumn::Conversions->value]));
    }

    /**
     * Ищем строку заголовков — первую, в которой распознаётся колонка «запрос».
     *
     * @param list<list<string>> $rows
     */
    private function findHeaderIndex(array $rows): int
    {
        $limit = min(count($rows), self::HEADER_SEARCH_LIMIT);

        for ($i = 0; $i < $limit; $i++) {
            foreach ($rows[$i] as $cell) {
                if (in_array($this->normalizeHeader($cell), ReportColumn::Query->aliases(), true)) {
                    return $i;
                }
            }
        }

        throw new RuntimeException(
            'Не найдена строка заголовков: в первых строках нет колонки с поисковым запросом. '
            . 'Ожидается выгрузка «Поисковые запросы» из Яндекс.Директа.',
        );
    }

    /**
     * Строим карту: логическая колонка => индекс столбца в файле.
     *
     * @param list<string> $header
     * @return array<string, int> ключи — значения ReportColumn (query, clicks, ...)
     */
    private function mapColumns(array $header): array
    {
        $map = [];
        foreach ($header as $index => $title) {
            $normalized = $this->normalizeHeader($title);
            foreach (ReportColumn::cases() as $column) {
                // Берём первое совпадение: если колонка уже найдена — не перезаписываем.
                if (!isset($map[$column->value]) && in_array($normalized, $column->aliases(), true)) {
                    $map[$column->value] = $index;
                }
            }
        }

        $this->assertRequiredColumnsPresent($map, $header);

        return $map;
    }

    /**
     * @param array<string, int> $map
     * @param list<string> $header
     */
    private function assertRequiredColumnsPresent(array $map, array $header): void
    {
        $missing = [];
        foreach (ReportColumn::cases() as $column) {
            if ($column->isRequired() && !isset($map[$column->value])) {
                $missing[] = $column->value;
            }
        }

        if ($missing !== []) {
            throw new RuntimeException(sprintf(
                'В отчёте не найдены обязательные колонки: %s. Найденные заголовки: %s',
                implode(', ', $missing),
                implode(' | ', $header),
            ));
        }
    }

    /**
     * Нормализуем заголовок для сравнения: нижний регистр, неразрывные пробелы
     * в обычные, схлопнутые пробелы, обрезанные края.
     */
    private function normalizeHeader(string $title): string
    {
        $title = str_replace(["\xC2\xA0", "\xE2\x80\xAF"], ' ', $title);
        $title = mb_strtolower(trim($title), 'UTF-8');

        return (string) preg_replace('/\s+/u', ' ', $title);
    }

    private function isTotalsRow(string $query): bool
    {
        $normalized = mb_strtolower($query, 'UTF-8');

        return str_starts_with($normalized, 'итого') || $normalized === '-';
    }

    /**
     * @param list<string> $cells
     */
    private function cell(array $cells, ?int $index): string
    {
        if ($index === null) {
            return '';
        }

        return $cells[$index] ?? '';
    }

    /**
     * Разбор целого числа с учётом пробелов-разделителей разрядов («1 234» → 1234).
     */
    private function toInt(string $value): int
    {
        return (int) round($this->toFloat($value));
    }

    /**
     * Разбор числа в русском формате: пробелы-разделители разрядов убираем,
     * десятичную запятую заменяем на точку («1 234,56» → 1234.56). Прочерк и
     * пустая ячейка означают ноль.
     */
    private function toFloat(string $value): float
    {
        $value = str_replace(["\xC2\xA0", "\xE2\x80\xAF", ' '], '', $value);
        $value = str_replace(',', '.', $value);

        if ($value === '' || $value === '-' || $value === '—') {
            return 0.0;
        }

        return (float) $value;
    }
}
