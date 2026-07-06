<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Cli;

use DirectQueryCleaner\Analysis\FrequencyAnalyzer;
use DirectQueryCleaner\Analysis\NegativeKeywordSuggester;
use DirectQueryCleaner\Analysis\QueryTokenizer;
use DirectQueryCleaner\Analysis\StopWords;
use DirectQueryCleaner\Analysis\WordStat;
use DirectQueryCleaner\Csv\CsvReader;
use DirectQueryCleaner\Report\ReportParser;
use InvalidArgumentException;
use RuntimeException;

/**
 * Точка сборки всего приложения: разбирает аргументы, соединяет читалку CSV,
 * парсер отчёта, анализатор и генератор кандидатов, печатает результат.
 *
 * Возвращает код возврата процесса (0 — успех, 1 — ошибка данных/файла,
 * 2 — ошибка аргументов), чтобы утилита корректно вела себя в скриптах и CI.
 */
final class Application
{
    public function run(array $argv): int
    {
        try {
            $options = Options::fromArgv($argv);
        } catch (InvalidArgumentException $e) {
            fwrite(STDERR, $e->getMessage() . "\n\n" . self::usage() . "\n");

            return 2;
        }

        if ($options->help) {
            echo self::usage() . "\n";

            return 0;
        }

        try {
            $report = (new ReportParser())->parse(
                (new CsvReader($options->delimiter))->read($options->inputPath),
            );

            $analyzer = new FrequencyAnalyzer(new QueryTokenizer(StopWords::russian()));
            $stats = $analyzer->analyze($report->rows);

            $candidates = (new NegativeKeywordSuggester())->suggest($stats, $options->criteria());

            echo (new ConsoleReport())->render(
                candidates: $candidates,
                criteria: $options->criteria(),
                rowsAnalyzed: count($report->rows),
                wordsTotal: count($stats),
                limit: $options->limit,
                conversionsPresent: $report->hasConversions,
            ) . "\n";

            if ($options->outputPath !== null) {
                $this->writeNegatives($options->outputPath, $candidates);
                echo "\nМинус-слова сохранены в файл: {$options->outputPath}\n";
            }

            return 0;
        } catch (RuntimeException $e) {
            fwrite(STDERR, 'Ошибка: ' . $e->getMessage() . "\n");

            return 1;
        }
    }

    /**
     * Сохраняет слова-кандидаты по одному на строку — готовый список для
     * вставки в минус-фразы Яндекс.Директа. В файл пишем весь список целиком;
     * --limit влияет только на вывод в консоль.
     *
     * @param list<WordStat> $candidates
     */
    private function writeNegatives(string $path, array $candidates): void
    {
        $lines = array_map(static fn (WordStat $stat): string => $stat->word, $candidates);

        if (file_put_contents($path, implode("\n", $lines) . "\n") === false) {
            throw new RuntimeException("Не удалось записать файл минус-слов: {$path}");
        }
    }

    private static function usage(): string
    {
        return <<<TXT
        direct-query-cleaner — подбор кандидатов в минус-слова из отчёта
        «Поисковые запросы» Яндекс.Директа.

        Использование:
          direct-query-cleaner <отчёт.csv> [опции]

        Опции:
          --min-clicks=N        минимум кликов у слова (по умолчанию 1)
          --max-conversions=N   максимум конверсий у слова (по умолчанию 0)
          --min-cost=F          минимальный расход у слова (по умолчанию 0)
          --limit=N             показать только первые N кандидатов
          --output=FILE         сохранить список минус-слов в файл
          --delimiter=CHAR      явно задать разделитель CSV (иначе автоопределение)
          -h, --help            показать эту справку

        Пример:
          direct-query-cleaner report.csv --min-clicks=5 --min-cost=300 --limit=50
        TXT;
    }
}
