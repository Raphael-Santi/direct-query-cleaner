<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Tests\Report;

use DirectQueryCleaner\Report\ParsedReport;
use DirectQueryCleaner\Report\ReportColumn;
use DirectQueryCleaner\Report\ReportParser;
use DirectQueryCleaner\Report\SearchQueryRow;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(ReportParser::class)]
#[CoversClass(ParsedReport::class)]
#[CoversClass(ReportColumn::class)]
#[CoversClass(SearchQueryRow::class)]
final class ReportParserTest extends TestCase
{
    /**
     * @return list<list<string>>
     */
    private function fullReport(): array
    {
        return [
            ['Отчёт «Поисковые запросы»'],
            ['Период: 01.06.2026 - 30.06.2026'],
            ['Поисковый запрос', 'Показы', 'Клики', 'Расход (руб.)', 'Конверсии'],
            ['купить пылесос', '1 200', '48', '3 600,00', '6'],
            ['ремонт пылесоса', '800', '40', '980,00', '0'],
            ['Итого', '2 000', '88', '4 580,00', '6'],
        ];
    }

    public function testSkipsTitleAndTotalsRows(): void
    {
        $report = (new ReportParser())->parse($this->fullReport());

        // Две строки данных: строки-заголовки над таблицей и «Итого» отброшены.
        self::assertCount(2, $report->rows);
    }

    public function testParsesRussianFormattedNumbers(): void
    {
        $row = (new ReportParser())->parse($this->fullReport())->rows[0];

        // «1 200» → 1200 (пробел-разделитель разрядов), «3 600,00» → 3600.00.
        self::assertSame('купить пылесос', $row->query);
        self::assertSame(1200, $row->impressions);
        self::assertSame(48, $row->clicks);
        self::assertSame(3600.0, $row->cost);
        self::assertSame(6, $row->conversions);
    }

    public function testDetectsConversionsColumnPresence(): void
    {
        self::assertTrue((new ReportParser())->parse($this->fullReport())->hasConversions);
    }

    public function testMissingConversionsColumnIsOptionalAndCountedAsZero(): void
    {
        $rows = [
            ['Поисковый запрос', 'Показы', 'Клики', 'Расход (руб.)'],
            ['ремонт пылесоса', '800', '40', '980,00'],
        ];

        $report = (new ReportParser())->parse($rows);

        self::assertFalse($report->hasConversions);
        self::assertSame(0, $report->rows[0]->conversions);
    }

    public function testThrowsWhenRequiredColumnMissing(): void
    {
        // Нет обязательной колонки «Клики» — парсер должен явно сообщить об ошибке.
        $rows = [
            ['Поисковый запрос', 'Показы', 'Расход (руб.)'],
            ['ремонт', '800', '980,00'],
        ];

        $this->expectException(RuntimeException::class);

        (new ReportParser())->parse($rows);
    }

    public function testThrowsWhenNoHeaderRow(): void
    {
        $this->expectException(RuntimeException::class);

        (new ReportParser())->parse([['просто', 'какие-то', 'данные'], ['1', '2', '3']]);
    }
}
