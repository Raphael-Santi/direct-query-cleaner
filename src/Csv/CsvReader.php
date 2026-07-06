<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Csv;

use RuntimeException;

/**
 * Читает CSV-файл отчёта и отдаёт «сырые» строки (массивы строк).
 *
 * Здесь решаются только технические проблемы формата, характерные для
 * выгрузок Яндекс.Директа, и ничего про смысл колонок — этим занят ReportParser.
 * Разделение «чтение файла» / «понимание колонок» позволяет тестировать
 * разбор отчёта на массивах в памяти, без файлов на диске.
 */
final class CsvReader
{
    /**
     * @param non-empty-string|null $delimiter Явный разделитель; null — определить автоматически.
     */
    public function __construct(
        private readonly ?string $delimiter = null,
    ) {
    }

    /**
     * @return list<list<string>> строки файла, каждая — список ячеек
     */
    public function read(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException("Файл отчёта не найден или недоступен для чтения: {$path}");
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException("Не удалось прочитать файл: {$path}");
        }

        $content = $this->normalizeEncoding($content);
        $content = $this->stripBom($content);

        $delimiter = $this->delimiter ?? $this->detectDelimiter($content);

        return $this->parse($content, $delimiter);
    }

    /**
     * Директ выгружает как UTF-8, так и Windows-1251. Если содержимое не является
     * корректным UTF-8, считаем его Windows-1251 и конвертируем — иначе кириллица
     * в заголовках и запросах превратится в «кракозябры».
     */
    private function normalizeEncoding(string $content): string
    {
        if (mb_check_encoding($content, 'UTF-8')) {
            return $content;
        }

        return mb_convert_encoding($content, 'UTF-8', 'Windows-1251');
    }

    /**
     * Убираем метку порядка байтов (BOM) в начале файла: Excel часто добавляет
     * её при сохранении CSV, и без удаления она приклеится к первому заголовку.
     */
    private function stripBom(string $content): string
    {
        $bom = "\xEF\xBB\xBF";

        return str_starts_with($content, $bom) ? substr($content, strlen($bom)) : $content;
    }

    /**
     * Определяем разделитель по первой непустой строке: берём тот из кандидатов
     * (таб, точка с запятой, запятая), который встречается чаще всего. Директ
     * обычно отдаёт таб или точку с запятой, но подстрахуемся на все случаи.
     *
     * @return non-empty-string
     */
    private function detectDelimiter(string $content): string
    {
        $firstLine = strtok($content, "\r\n") ?: '';

        $candidates = ["\t" => 0, ';' => 0, ',' => 0];
        foreach ($candidates as $char => $_) {
            $candidates[$char] = substr_count($firstLine, $char);
        }

        arsort($candidates);
        $best = array_key_first($candidates);

        // Если разделителей не нашлось вовсе — по умолчанию точка с запятой.
        return $candidates[$best] > 0 ? $best : ';';
    }

    /**
     * @return list<list<string>>
     */
    private function parse(string $content, string $delimiter): array
    {
        // Разбираем через поток в памяти: fgetcsv корректно учитывает кавычки
        // (в отличие от простого explode по разделителю).
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('Не удалось открыть временный поток для разбора CSV');
        }

        fwrite($stream, $content);
        rewind($stream);

        $rows = [];
        while (($cells = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
            // Пустые строки fgetcsv отдаёт как [null] — пропускаем их.
            if ($cells === [null]) {
                continue;
            }

            $rows[] = array_map(static fn (?string $cell): string => trim((string) $cell), $cells);
        }

        fclose($stream);

        return $rows;
    }
}
