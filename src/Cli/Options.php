<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Cli;

use DirectQueryCleaner\Analysis\SuggestionCriteria;
use InvalidArgumentException;

/**
 * Разобранные аргументы командной строки.
 *
 * Разбор вынесен из точки входа в отдельный объект, чтобы его можно было
 * протестировать без запуска реального процесса. Сам объект неизменяемый.
 */
final readonly class Options
{
    public function __construct(
        public string $inputPath,
        public int $minClicks = 1,
        public int $maxConversions = 0,
        public float $minCost = 0.0,
        public ?int $limit = null,
        public ?string $outputPath = null,
        public ?string $delimiter = null,
        public bool $help = false,
    ) {
    }

    /**
     * Собирает Options из массива аргументов ($argv).
     *
     * @param list<string> $argv аргументы включая имя скрипта в [0]
     * @throws InvalidArgumentException при неизвестном флаге или отсутствии файла
     */
    public static function fromArgv(array $argv): self
    {
        $inputPath = null;
        $minClicks = 1;
        $maxConversions = 0;
        $minCost = 0.0;
        $limit = null;
        $outputPath = null;
        $delimiter = null;

        // Пропускаем argv[0] — это путь к самому скрипту.
        foreach (array_slice($argv, 1) as $arg) {
            if ($arg === '-h' || $arg === '--help') {
                return new self(inputPath: '', help: true);
            }

            if (!str_starts_with($arg, '--')) {
                // Первый позиционный аргумент — путь к CSV-отчёту.
                $inputPath ??= $arg;
                continue;
            }

            [$name, $value] = array_pad(explode('=', substr($arg, 2), 2), 2, null);

            match ($name) {
                'min-clicks' => $minClicks = self::intValue($name, $value),
                'max-conversions' => $maxConversions = self::intValue($name, $value),
                'min-cost' => $minCost = self::floatValue($name, $value),
                'limit' => $limit = self::intValue($name, $value),
                'output' => $outputPath = self::stringValue($name, $value),
                'delimiter' => $delimiter = self::stringValue($name, $value),
                default => throw new InvalidArgumentException("Неизвестный флаг: --{$name}"),
            };
        }

        if ($inputPath === null) {
            throw new InvalidArgumentException('Не указан путь к CSV-отчёту.');
        }

        return new self(
            inputPath: $inputPath,
            minClicks: $minClicks,
            maxConversions: $maxConversions,
            minCost: $minCost,
            limit: $limit,
            outputPath: $outputPath,
            delimiter: $delimiter,
        );
    }

    /**
     * Пороговые значения для отбора кандидатов — готовый объект критериев.
     */
    public function criteria(): SuggestionCriteria
    {
        return new SuggestionCriteria(
            minClicks: $this->minClicks,
            maxConversions: $this->maxConversions,
            minCost: $this->minCost,
        );
    }

    private static function stringValue(string $name, ?string $value): string
    {
        if ($value === null || $value === '') {
            throw new InvalidArgumentException("Флагу --{$name} нужно значение: --{$name}=...");
        }

        return $value;
    }

    private static function intValue(string $name, ?string $value): int
    {
        $value = self::stringValue($name, $value);
        if (!ctype_digit($value)) {
            throw new InvalidArgumentException("Флаг --{$name} ожидает целое число, получено: {$value}");
        }

        return (int) $value;
    }

    private static function floatValue(string $name, ?string $value): float
    {
        $value = self::stringValue($name, $value);
        if (!is_numeric($value)) {
            throw new InvalidArgumentException("Флаг --{$name} ожидает число, получено: {$value}");
        }

        return (float) $value;
    }
}
